<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\UserImageUploadedMail;
use App\Models\Country;
use App\Models\IpAddressLog;

use App\Models\State;
use App\Models\City;
use App\Models\User;
use App\Services\GeoService;
use Exception;
use Illuminate\Http\Request;
use App\Models\Image;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\GeocodingService;
use App\Http\Controllers\Api\AuthController;

class ImageController extends Controller
{

    private function getRealClientIp(): string
    {
        $keys = [
            'HTTP_CF_CONNECTING_IP',           // Cloudflare (highest priority)
            'HTTP_X_REAL_IP',                  // Nginx / some proxies
            'HTTP_X_FORWARDED_FOR',            // Common proxy header
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR'                      // last resort
        ];

        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $value = $_SERVER[$key];

                // Handle comma-separated proxy chains → take first IP
                if (strpos($value, ',') !== false) {
                    $ips = explode(',', $value);
                    $ip  = trim($ips[0]);
                } else {
                    $ip = trim($value);
                }

                // Validate IP (exclude private/reserved ranges)
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return 'unknown';
    }

    

    protected GeocodingService $geocodingService;

    public function __construct(GeocodingService $geocodingService)
    {
        $this->geocodingService = $geocodingService;
    }


    public function uploadunknown(Request $request)
    {
        // ✅ Custom Validator (without max rule for size)
        $validator = Validator::make($request->all(), [
            'country_id' => 'required|exists:countries,id',
            'state_id'   => 'required|exists:states,id',
            'city_name'  => 'required|string|max:255',
            'images'     => 'required|array|max:20',
            'images.*'   => 'required|image|mimes:jpg,jpeg,png,webp',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }
    
        // ✅ Manual file size check (15MB = 15728640 bytes)
        foreach ($request->file('images') as $file) {
    
            if ($file->getSize() > 15 * 1024 * 1024) {
    
                return response()->json([
                    'status'  => false,
                    'message' => 'File "' . $file->getClientOriginalName() . '" must not be greater than 15MB.'
                ], 422);
            }
        }
    
        $clientIp = $this->getRealClientIp();
    
        Log::info('Anonymous upload IP detection', [
            'detected_ip' => $clientIp,
        ]);
    
        $token = $request->unknown_token ?? $this->generateToken();
    
        $country = Country::findOrFail($request->country_id);
        $state   = State::findOrFail($request->state_id);
    
        $inputCity = strtolower(trim($request->city_name));
    
        $city = City::where('state_id', $state->id)
            ->whereRaw('LOWER(name) = ?', [$inputCity])
            ->first();
    
        if (!$city) {
    
            $coordinates = $this->geocodingService->validateCityStrict(
                $request->city_name,
                $state->name,
                $country->name
            );
    
            if (!$coordinates) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid city name. Please enter a valid city.'
                ], 422);
            }
    
            $city = City::create([
                'state_id'  => $state->id,
                'name'      => $inputCity,
                'latitude'  => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
            ]);
        }
    
        $latitude  = $city->latitude;
        $longitude = $city->longitude;
    
        $backupFolder    = public_path('backup/original');
        $optimizedFolder = public_path('uploads/images');
    
        try {
            if (!File::exists($backupFolder)) {
                File::makeDirectory($backupFolder, 0755, true);
            }
    
            if (!File::exists($optimizedFolder)) {
                File::makeDirectory($optimizedFolder, 0755, true);
            }
        } catch (Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Server error: cannot create upload directories.'
            ], 500);
        }
    
        if (!is_writable($backupFolder) || !is_writable($optimizedFolder)) {
            return response()->json([
                'status'  => false,
                'message' => 'Server error: upload directories not writable.'
            ], 500);
        }
    
        $uploaded = [];
    
        foreach ($request->file('images') as $file) {
    
            $name = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
    
            $backupPath    = $backupFolder . '/' . $name;
            $optimizedPath = $optimizedFolder . '/' . $name;
    
            try {
                $file->move($backupFolder, $name);
            } catch (Exception $e) {
                continue;
            }
    
            try {
                $this->processImageWithGD($backupPath, $optimizedPath);
    
                $relativePath = '/uploads/images/' . $name;
    
                $uploaded[] = Image::create([
                    'unknown_token' => $token,
                    'country_id'    => $country->id,
                    'state_id'      => $state->id,
                    'city_id'       => $city->id,
                    'file_path'     => $relativePath,
                    'file_url'      => url($relativePath),
                    'latitude'      => $latitude,
                    'longitude'     => $longitude,
                ]);
                DB::table('user_logs')->insert([
    'user_id'    => null,  // Guest user
    'ip_address' => $this->getRealClientIp(),
    'action'     => 'image_upload'
]);
    
            } catch (Exception $e) {
                Log::error("Image processing failed for {$name}: " . $e->getMessage());
                continue;
            }
        }
    
        IpAddressLog::create([
            'user_id'      => $token,
            'ip_addresses' => $clientIp,
            'date'         => now()->toDateString(),
            'action'       => 'guest_upload',
        ]);

 $subject = "Plenty of Feet - Images Uploaded (Pending Approval)";
          $message1='<h2>Plenty of Feet</h2>

<p>Hello Admin,</p>

<p>A user has uploaded new images on <strong>Plenty of Feet</strong>.</p>

<p>All uploaded images are currently <strong>under review</strong> and are waiting for your approval.</p>

<p>Please review the images and take the necessary action.</p>

<br>

<p>Thank you,</p>

<p>Plenty of Feet System</p>';

    
    $headers = "MIME-Version: 1.0" . "\r\n";
                        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                        $headers .= "From: Plenty of Feet <support@plentyoffeet.com>" . "\r\n";
 
 mail("support@plentyoffeet.com,lucky.agarwal@cnel.in", $subject, $message1, $headers);
    
        return response()->json([
            'status'        => true,
            'message'       => 'Images uploaded successfully',
            'unknown_token' => $token,
            'data'          => $uploaded
        ]);
    }
     


    public function upload(Request $request)
    {
        Log::info('📥 Upload API called', $request->all());
    
        // ✅ VALIDATION
        $validator = Validator::make($request->all(), [
            'country_id' => 'required|exists:countries,id',
            'state_id'   => 'required|exists:states,id',
            'city_name'  => 'required|string|max:255',
            'images'     => 'required|array|max:20',
            'images.*'   => 'required|image|mimes:jpg,jpeg,png,webp',
        ]);
    
        if ($validator->fails()) {
            Log::warning('❌ Validation failed', $validator->errors()->toArray());
    
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }
    
        // ✅ SIZE CHECK
        foreach ($request->file('images') as $file) {
            if ($file->getSize() > 15 * 1024 * 1024) {
    
                Log::warning('❌ File too large', [
                    'file' => $file->getClientOriginalName(),
                    'size' => $file->getSize()
                ]);
    
                return response()->json([
                    'status'  => false,
                    'message' => 'File "' . $file->getClientOriginalName() . '" must not be greater than 15MB.'
                ], 422);
            }
        }
    
        $user = auth()->user();
        Log::info('👤 User detected', ['user_id' => $user?->id, 'email' => $user?->email]);
    
        $country = Country::findOrFail($request->country_id);
        $state   = State::findOrFail($request->state_id);
    
        $inputCity = strtolower(trim($request->city_name));

        $city = City::where('state_id', $state->id)
            ->whereRaw('LOWER(name) = ?', [$inputCity])
            ->first();
    
        if (!$city) {
            $coordinates = $this->geocodingService->validateCityStrict(
                $request->city_name,
                $state->name,
                $country->name
            );
        
            if (!$coordinates) {
                Log::warning('❌ Invalid city', [
                    'city'    => $request->city_name,
                    'state'   => $state->name,
                    'country' => $country->name,
                ]);
        
                return response()->json([
                    'status'  => false,
                    'message' => 'Invalid city name. Please enter a valid city.'
                ], 422);
            }

            $city = City::create([
                'state_id'  => $state->id,
                'name'      => $inputCity,
                'latitude'  => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
            ]);
    
            Log::info('🏙️ New city created', ['city' => $city->name]);
        }
    
        $backupFolder    = public_path('backup/original');
        $optimizedFolder = public_path('uploads/images');
    
        try {
            if (!File::exists($backupFolder)) {
                File::makeDirectory($backupFolder, 0755, true);
                Log::info('📁 Backup folder created');
            }
    
            if (!File::exists($optimizedFolder)) {
                File::makeDirectory($optimizedFolder, 0755, true);
                Log::info('📁 Optimized folder created');
            }
        } catch (\Exception $e) {
            Log::error('❌ Directory creation failed', ['error' => $e->getMessage()]);
    
            return response()->json([
                'status'  => false,
                'message' => 'Server error: cannot create upload directories.'
            ], 500);
        }
    
        if (!is_writable($backupFolder) || !is_writable($optimizedFolder)) {
            Log::error('❌ Folder not writable');
    
            return response()->json([
                'status'  => false,
                'message' => 'Server error: upload directories not writable.'
            ], 500);
        }
    
        $uploaded = [];
    
        foreach ($request->file('images') as $file) {
    
            $name = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
    
            Log::info('📸 Processing image', ['file' => $name]);
    
            try {
                $file->move($backupFolder, $name);
            } catch (\Exception $e) {
                Log::error('❌ Backup save failed', ['error' => $e->getMessage()]);
                continue;
            }
    
            try {
                $this->processImageWithGD(
                    $backupFolder . '/' . $name,
                    $optimizedFolder . '/' . $name
                );
    
                $relativePath = 'uploads/images/' . $name;
    
                $uploaded[] = Image::create([
                    'user_id'    => $user->id,
                    'country_id' => $country->id,
                    'state_id'   => $state->id,
                    'city_id'    => $city->id,
                    'file_path'  => $relativePath,
                    'file_url'   => url($relativePath),
                    'latitude'   => $city->latitude,
                    'longitude'  => $city->longitude,
                ]);
    
                Log::info('✅ Image saved', ['file' => $relativePath]);
    
            } catch (\Exception $e) {
                Log::error('❌ Image processing failed', ['error' => $e->getMessage()]);
                continue;
            }
        }
    
        // 📩 SEND MAIL

        
                                $to = $user->email;
                        $subject = "Plenty of Feet - Images Uploaded (Pending Approval)";

                        $message = "
                        <h2>Plenty of Feet</h2>

<p>Hello ". $user->name .",</p>

<p>Your images have been successfully uploaded on <strong>Plenty of Feet</strong>.</p>

<p><strong>Total Images Uploaded:</strong> ".count($uploaded) ."</p>

<p>All uploaded images are currently <strong>under review</strong> and are waiting for admin approval.</p>

<p>You will be notified once your images are approved.</p>

<br>

<p>Thank you for using Plenty of Feet.</p>

<p>— Plenty of Feet Team</p>
                        ";

                        $message1='<h2>Plenty of Feet</h2>

<p>Hello Admin,</p>

<p>A user has uploaded new images on <strong>Plenty of Feet</strong>.</p>

<p>All uploaded images are currently <strong>under review</strong> and are waiting for your approval.</p>

<p>Please review the images and take the necessary action.</p>

<br>

<p>Thank you,</p>

<p>Plenty of Feet System</p>';

                        $headers = "MIME-Version: 1.0" . "\r\n";
                        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                        $headers .= "From: Plenty of Feet <support@plentyoffeet.com>" . "\r\n";

                        if (mail($to, $subject, $message, $headers)) {
                            Log::info('📧 Mail sent to user', ['email' => $user->email]);
                            mail("support@plentyoffeet.com,lucky.agarwal@cnel.in", $subject, $message1, $headers);
                        } else {
                            Log::warning('⚠️ Mail not sent (no images or email)');
                        }



                        
        // try {
        //     if (count($uploaded) > 0 && !empty($user->email)) {
    
        //         Mail::to($user->email)->send(
        //             new UserImageUploadedMail($uploaded, $user)
        //         );
    
        //         Log::info('📧 Mail sent to user', ['email' => $user->email]);
    
        //     } else {
        //         Log::warning('⚠️ Mail not sent (no images or email)');
        //     }
        // } catch (\Exception $e) {
        //     Log::error('❌ Mail failed', ['error' => $e->getMessage()]);
        // }
    
        Log::info('✅ Upload completed', ['total_uploaded' => count($uploaded)]);

         $clientIp = $this->getRealClientIp();
               IpAddressLog::create([
            'user_id'      => $user->id,
            'ip_addresses' => $clientIp,
            'date'         => now()->toDateString(),
            'action'       => 'image_upload',
        ]);

    
        return response()->json([
            'status'  => true,
            'message' => 'Images uploaded successfully and pending approval',
            'city'    => $city,
            'data'    => $uploaded
        ]);
    }
    
        /**
         * Process an image using GD: resize if width > 1600, compress to <1MB.
         *
         * @param string $inputPath  Full path to the original image.
         * @param string $outputPath Full path where the optimized image will be saved.
         * @throws Exception
         */
        protected function processImageWithGD(string $inputPath, string $outputPath): void
    {
        // Detect image type
        $imageType = exif_imagetype($inputPath);
        if ($imageType === false) {
            $extension = strtolower(pathinfo($inputPath, PATHINFO_EXTENSION));
            $map = [
                'jpg'  => IMAGETYPE_JPEG,
                'jpeg' => IMAGETYPE_JPEG,
                'png'  => IMAGETYPE_PNG,
                'webp' => IMAGETYPE_WEBP,
            ];
            $imageType = $map[$extension] ?? null;
            if (!$imageType) {
                throw new Exception('Unable to detect image type.');
            }
        }

        // Determine output format based on destination file extension
        $destExt = strtolower(pathinfo($outputPath, PATHINFO_EXTENSION));
        $outputToJpeg = ($destExt === 'jpg' || $destExt === 'jpeg');

        // Create source image resource
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $src = imagecreatefromjpeg($inputPath);
                $saveFunction = 'imagejpeg';
                $quality = 85;
                break;
            case IMAGETYPE_PNG:
                $src = imagecreatefrompng($inputPath);
                // If output is JPG, we'll handle later; otherwise keep PNG
                $saveFunction = $outputToJpeg ? 'imagejpeg' : 'imagepng';
                $quality = 85;
                $compression = 6;
                break;
            case IMAGETYPE_WEBP:
                if (!function_exists('imagecreatefromwebp')) {
                    throw new Exception('WEBP support is not enabled in GD.');
                }
                $src = imagecreatefromwebp($inputPath);
                $saveFunction = 'imagewebp';
                $quality = 85;
                break;
            default:
                throw new Exception('Unsupported image type.');
        }

        if (!$src) {
            throw new Exception('Failed to create image resource.');
        }

        // ---------- EXIF ORIENTATION CORRECTION (JPEG only) ----------
        if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($inputPath);
            if (!empty($exif['Orientation'])) {
                $orientation = $exif['Orientation'];
                $rotate = 0;
                $flip = null;

                switch ($orientation) {
                    case 2:
                        $flip = IMG_FLIP_HORIZONTAL;
                        break;
                    case 3:
                        $rotate = 180;
                        break;
                    case 4:
                        $flip = IMG_FLIP_VERTICAL;
                        break;
                    case 5:
                        $rotate = -90;
                        $flip = IMG_FLIP_HORIZONTAL;
                        break;
                    case 6:
                        $rotate = -90;
                        break;
                    case 7:
                        $rotate = 90;
                        $flip = IMG_FLIP_HORIZONTAL;
                        break;
                    case 8:
                        $rotate = 90;
                        break;
                    default:
                        // orientation 1 or unknown – no action
                }

                if ($rotate !== 0) {
                    $rotated = imagerotate($src, $rotate, 0);
                    if ($rotated === false) {
                        throw new Exception('Failed to rotate image.');
                    }
                    imagedestroy($src);
                    $src = $rotated;
                }

                if ($flip !== null) {
                    imageflip($src, $flip);
                }
            }
        }

        // ---------- PNG → JPG conversion: fill transparency with white ----------
        if ($imageType === IMAGETYPE_PNG && $outputToJpeg) {
            $width = imagesx($src);
            $height = imagesy($src);
            $newImage = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($newImage, 255, 255, 255);
            imagefilledrectangle($newImage, 0, 0, $width, $height, $white);
            imagecopy($newImage, $src, 0, 0, 0, 0, $width, $height);
            imagedestroy($src);
            $src = $newImage;
        }

        // ---------- Resize if width > 1600 ----------
        $origWidth = imagesx($src);
        $origHeight = imagesy($src);
        if ($origWidth > 1600) {
            $newWidth = 1600;
            $newHeight = (int) round($origHeight * ($newWidth / $origWidth));
            $dst = imagecreatetruecolor($newWidth, $newHeight);

            // Handle transparency for non-JPEG outputs
            if (!$outputToJpeg && ($imageType === IMAGETYPE_PNG || $imageType === IMAGETYPE_WEBP)) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
                imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
            }

            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
            imagedestroy($src);
            $src = $dst;
        }

        // ---------- Compress to <15MB ----------
        $tempFile = tempnam(sys_get_temp_dir(), 'img_opt_');
        $targetSize = 15 * 1024 * 1024; // 15MB

        if ($saveFunction === 'imagepng') {
            $maxCompression = 9;
            do {
                imagepng($src, $tempFile, $compression);
                $size = filesize($tempFile);
                if ($size <= $targetSize) break;
                $compression++;
            } while ($compression <= $maxCompression);
        } else {
            $minQuality = 30;
            do {
                $saveFunction($src, $tempFile, $quality);
                $size = filesize($tempFile);
                if ($size <= $targetSize) break;
                $quality -= 5;
            } while ($quality >= $minQuality);
        }

        // Move final file to destination
        if (!rename($tempFile, $outputPath)) {
            throw new Exception('Failed to move optimized image to destination.');
        }
        chmod($outputPath, 0644);

        imagedestroy($src);
    }

/**
 * Generate a secure anonymous upload token
 */
private function generateToken(): string
{
    return hash(
        'sha256',
        Str::uuid()->toString() . now()->timestamp . random_bytes(16)
    );
}

public function getUserImages(Request $request)
{
    $validator = Validator::make($request->all(), [
        'username'    => 'required|string|exists:users,username',
        'country_id'  => 'nullable|exists:countries,id',
        'search'      => 'nullable|string',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    /*
    |----------------------------------------------------------------------
    | USERNAME ➜ USER_ID (SAFE)
    |----------------------------------------------------------------------
    */
    $userId = User::where('username', $request->username)
                  ->value('id');   // 🔥 DIRECT, FAST, SAFE

    /*
    |----------------------------------------------------------------------
    | IMAGES QUERY (STRICTLY USER-BASED)
    |----------------------------------------------------------------------
    */
    $query = DB::table('images as i')
        ->leftJoin('countries as co', 'co.id', '=', 'i.country_id')
        ->leftJoin('states as st', 'st.id', '=', 'i.state_id')
        ->leftJoin('cities as ci', 'ci.id', '=', 'i.city_id')
        ->select(
            'i.id',
            'i.user_id',
            'i.country_id',
            'i.state_id',
            'i.city_id',
            'co.name as country',
            'st.name as state',
            'ci.name as city',
            DB::raw("CONCAT('https://plentyoffeet.com/laravel/public/', i.file_path) as image_url"),
            'i.created_at'
        )
        ->where('i.user_id', $userId); // 🔐 HARD FILTER

    /*
    |----------------------------------------------------------------------
    | OPTIONAL FILTERS
    |----------------------------------------------------------------------
    */
    if ($request->filled('country_id')) {
        $query->where('i.country_id', $request->country_id);
    }

    if ($request->filled('search')) {
        $search = strtolower(trim($request->search));

        $query->where(function ($q) use ($search) {
            $q->whereRaw('LOWER(co.name) LIKE ?', ["%{$search}%"])
              ->orWhereRaw('LOWER(st.name) LIKE ?', ["%{$search}%"])
              ->orWhereRaw('LOWER(ci.name) LIKE ?', ["%{$search}%"]);
        });
    }

    $images = $query
        ->orderByDesc('i.created_at')
        ->get();

    return response()->json([
        'status'  => true,
        'message' => 'User images fetched successfully',
        'user_id' => $userId,   // 🧪 optional (frontend debug)
        'data'    => $images,
    ]);
}

public function deleteByImageId(Request $request)
{
    // ✅ Validate input
    $validator = Validator::make($request->all(), [
        'image_id' => 'required|exists:images,id',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    // ✅ Find image
    $image = Image::find($request->image_id);

    if (! $image) {
        return response()->json([
            'status'  => false,
            'message' => 'Image not found'
        ], 404);
    }

    // ✅ Delete physical file (if exists)
    if ($image->file_path && file_exists(public_path($image->file_path))) {
        @unlink(public_path($image->file_path));
    }

    // ✅ Delete DB record
    $image->delete();

    return response()->json([
        'status'  => true,
        'message' => 'Image deleted successfully',
        'image_id'=> $request->image_id
    ]);
}


    public function index(Request $request)
    {
         
        $query = Image::with(['user', 'country', 'state', 'city'])
        ->latest();

    // ✅ Apply filter if user_id exists
    if ($request->has('userid')) {
        $query->where('user_id', $request->userid);
    }

    $images = $query->get()->map(function ($image) {
        return [
            'id'         => $image->id,
            'image_url'  => url($image->file_path),
            'user_id'    => $image->user_id,
            'country'    => $image->country->name ?? null,
            'state'      => $image->state->name ?? null,
            'city'       => $image->city->name ?? null,
            'latitude'   => optional($image->city)->latitude,
            'longitude'  => optional($image->city)->longitude,
            'created_at' => $image->created_at->toDateTimeString(),
        ];
    });

    return response()->json([
        'status' => true,
        'data'   => $images,
    ]);
    }

    public function show($id)
    {
        $image = Image::with(['user', 'country', 'state', 'city'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'data'   => [
                'id'         => $image->id,
                'image_url'  => url($image->file_path),
                'user_id'    => $image->user_id,
                'country'    => $image->country->name ?? null,
                'state'      => $image->state->name ?? null,
                'city'       => $image->city->name ?? null,
                'latitude'   => $image->city->latitude,
                'longitude'  => $image->city->longitude,
                'created_at' => $image->created_at->toDateTimeString(),
            ]
        ]);
    }

    // Add this method to your ImageController class

/**
 * Get images grouped by latitude and longitude
 */

 public function groupedByLocation(Request $request)
 {
     $validator = Validator::make($request->all(), [
         'country' => 'nullable|string',
         'state'   => 'nullable|string',
         'city'    => 'nullable|string',
         'status'  => 'nullable|in:pending,approved,rejected',
     ]);
 
     if ($validator->fails()) {
         return response()->json([
             'status' => false,
             'errors' => $validator->errors()
         ], 422);
     }
 
     $records = DB::table('images as i')
         ->leftJoin('countries as co', 'co.id', '=', 'i.country_id')
         ->leftJoin('states as st', 'st.id', '=', 'i.state_id')
         ->leftJoin('cities as ci', 'ci.id', '=', 'i.city_id')
         ->leftJoin('users as u', 'u.id', '=', 'i.user_id')
         ->select(
             'ci.id as city_id',
             'ci.name as city_name',
             'st.name as state_name',
             'co.name as country_name',
 
             // ✅ CITY-LEVEL coordinates only
             'ci.latitude as city_latitude',
             'ci.longitude as city_longitude',
 
             'i.id as image_id',
             'i.file_path',
             'u.username as user_name'
         )
         ->where('i.status', 'approved')
 
         /* 🔍 CITY LIKE SEARCH */
         ->when($request->filled('city'), function ($q) use ($request) {
             $city = strtolower(trim($request->city));
             $q->whereRaw('LOWER(ci.name) LIKE ?', ["%{$city}%"]);
         })
 
         /* 🔍 STATE LIKE SEARCH */
         ->when($request->filled('state'), function ($q) use ($request) {
             $state = strtolower(trim($request->state));
             $q->whereRaw('LOWER(st.name) LIKE ?', ["%{$state}%"]);
         })
 
         /* 🔍 COUNTRY LIKE SEARCH */
         ->when($request->filled('country'), function ($q) use ($request) {
             $country = strtolower(trim($request->country));
             $q->whereRaw('LOWER(co.name) LIKE ?', ["%{$country}%"]);
         })
 
         ->orderBy('ci.name')
         ->get();
 
     /* ✅ GROUP BY CITY (INTENTIONALLY CITY-LEVEL) */
     $grouped = $records->groupBy('city_id')->map(function ($items) {
         $first = $items->first();
 
         return [
             'city'      => $first->city_name,
             'state'     => $first->state_name,
             'country'   => $first->country_name,
 
             // ✅ One coordinate per city
             'latitude'  => (float) $first->city_latitude,
             'longitude' => (float) $first->city_longitude,
 
             'images'    => $items->map(function ($img) {
                 return [
                     'id'        => $img->image_id,
                     'image_url' => url($img->file_path),
                     'user_name' => $img->user_name,
                 ];
             })->values(),
         ];
     })->values();
 
     return response()->json([
         'status' => true,
         'data'   => $grouped
     ]);
 }
 
/**
 * Calculate distance between two coordinates using Haversine formula
 */
private function calculateDistance($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 6371; // Earth's radius in kilometers

    $latDelta = deg2rad($lat2 - $lat1);
    $lonDelta = deg2rad($lon2 - $lon1);

    $a = sin($latDelta / 2) * sin($latDelta / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($lonDelta / 2) * sin($lonDelta / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
    return $earthRadius * $c; // Distance in kilometers
}

/**
 * Alternative: Group by rounded coordinates (simpler approach)
 */


/**
 * Get images at a specific location with pagination
 */


    // List all pending images
    public function pendingImages(Request $request)
    {

     $query = Image::where('status', 'pending');

        if ($request->has('userid')) {
           
        $query->where('user_id', $request->userid);
    }
          $images = $query->get()->map(function ($image) {
        return [
            'id'        => $image->id,
            'image_url' => asset($image->file_path),
            'user_id'   => $image->user_id,
            'status'    => $image->status,
            'latitude'  => optional($image->city)->latitude,
            'longitude' => optional($image->city)->longitude,
        ];
    });

    return response()->json([
        'status' => true,
        'data'   => $images,
    ]);
    }

    public function approvedImages()
    {
        $images = Image::where('status', 'approved')->get()->map(function ($image) {
            return [
                'id'        => $image->id,
                'image_url' => asset($image->file_path),
                'user_id'   => $image->user_id,
                'status'    => $image->status,
                'latitude'  => $image->city->latitude,
                'longitude' => $image->city->longitude,
            ];
        });

        return response()->json([
            'status' => true,
            'data'   => $images,
        ]);
    }

    public function rejectedImages()
    {
        $images = Image::where('status', 'rejected')->get()->map(function ($image) {
            return [
                'id'        => $image->id,
                'image_url' => asset($image->file_path),
                'user_id'   => $image->user_id,
                'status'    => $image->status,
                'latitude'  => $image->city->latitude,
                'longitude' => $image->city->longitude,
            ];
        });

        return response()->json([
            'status' => true,
            'data'   => $images,
        ]);
    }

    // Approve an image
    public function approve($id)
    {
        $image = Image::findOrFail($id);
        $image->status = 'approved';
        $image->save();

        return response()->json([
            'status' => true,
            'message' => 'Image approved successfully',
            'data' => $image,
        ]);
    }

    // Reject an image
    public function reject($id)
    {
        $image = Image::findOrFail($id);
        $image->status = 'rejected';
        $image->save();

        return response()->json([
            'status' => true,
            'message' => 'Image rejected successfully',
            'data' => $image,
        ]);
    }

    public function imagesByStatus($status)
    {
        $validStatuses = ['pending', 'approved', 'rejected'];
        if (!in_array($status, $validStatuses)) {
            return response()->json(['status'=>false,'message'=>'Invalid status'], 400);
        }

        $images = Image::where('status', $status)->get();

        return response()->json([
            'status' => true,
            'data' => $images,
        ]);
    }

    // New method: Update location for an existing image
    public function updateLocation(Request $request, $id)
    {
        $request->validate([
            'latitude'  => 'required|string|max:255',
            'longitude' => 'required|string|max:255',
        ]);

        $image = Image::findOrFail($id);
        $image->latitude = $this->sanitizeCoordinate($request->latitude);
        $image->longitude = $this->sanitizeCoordinate($request->longitude);
        $image->save();

        return response()->json([
            'status' => true,
            'message' => 'Location updated successfully',
            'data' => $image,
        ]);
    }

    // Helper method to sanitize coordinate
    private function sanitizeCoordinate($coordinate)
    {
        if (empty($coordinate)) {
            return null;
        }
        
        // Remove any non-numeric characters except decimal point and minus sign
        $cleaned = preg_replace('/[^0-9\.\-]/', '', $coordinate);
        
        // Ensure it's a valid float
        if (is_numeric($cleaned)) {
            return $cleaned;
        }
        
        return null;
    }

    // Helper method to validate coordinate
    private function isValidCoordinate($coordinate)
    {
        if (empty($coordinate)) {
            return false;
        }
        
        $cleaned = $this->sanitizeCoordinate($coordinate);
        
        if ($cleaned === null) {
            return false;
        }
        
        $floatValue = floatval($cleaned);
        
        // Validate latitude range
        if (strpos($coordinate, '-') === false) { // Positive latitude
            return $floatValue >= -90 && $floatValue <= 90;
        }
        
        // For longitude, just check if it's a valid float
        return is_numeric($cleaned);
    }
} 
