<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    // Stats for top cards
    public function stats()
    {
        return response()->json([
            'data' => [
                'total_users'      => DB::table('users')->count(),
                'active_users'     => DB::table('users')->whereNotNull('last_login_at')->whereDate('last_login_at', today())->count(),
                      'creators' => DB::table('users')
    ->join('images', 'users.id', '=', 'images.user_id')
    ->where('users.type', 1)
    ->groupBy('users.id')
    ->havingRaw('COUNT(images.id) >= 5')
    ->select('users.id')
    ->get()
    ->count(),
                'suspicious'       => DB::table('users')->where('is_suspended', 1)->count(),
                'uploads_today'    => DB::table('images')->whereDate('uploaded_at', today())->count(),
                'uploads_pending'  => DB::table('images')->where('status', 'pending')->count(),
                'uploads_approved' => DB::table('images')->where('status', 'approved')->count(),
                'uploads_rejected' => DB::table('images')->where('status', 'rejected')->count(),
            ]
        ]);
    }

    // All users list
    public function users()
    {
        $users = DB::table('users')
            ->select(
                'id', 'username as name', 'email',
                'last_ip_address as latest_ip',
                'created_at', 'last_login_at as last_login',
                'is_suspended as is_suspicious'
            )
            ->selectRaw('(SELECT COUNT(*) FROM images WHERE images.user_id = users.id) as uploads_count')
            ->selectRaw('(SELECT COUNT(*) FROM images WHERE images.user_id = users.id AND images.status = "approved") as uploads_approved')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $users]);
    }

    // User images
    public function userImages($id)
    {
        $images = DB::table('images')
            ->where('user_id', $id)
            ->select('id', 'file_path', 'status', 'created_at')
            ->selectRaw('CONCAT("https://plentyoffeet.com/storage/", file_path) as url')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $images]);
    }

    // Delete user
    public function deleteUser($id)
    {
        DB::table('images')->where('user_id', $id)->delete();
        DB::table('users')->where('id', $id)->delete();
        return response()->json(['message' => 'User deleted successfully']);
    }

    // Suspend user
    public function suspendUser($id)
    {
        DB::table('users')->where('id', $id)->update(['is_suspended' => 1]);
        return response()->json(['message' => 'User suspended']);
    }

    // Fraud signals
    public function fraudSignals()
    {
        $signals = [];

        // Same IP users
        $sameIp = DB::table('users')
            ->select('last_ip_address', DB::raw('COUNT(*) as cnt'), DB::raw('GROUP_CONCAT(username SEPARATOR ", ") as usernames'))
            ->whereNotNull('last_ip_address')
            ->groupBy('last_ip_address')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($sameIp as $s) {
            $signals[] = ['message' => $s->cnt . ' users share same IP ' . $s->last_ip_address . ': ' . $s->usernames];
        }

        // Quick signups (within 10 min)
        $quickSignups = DB::select("
            SELECT COUNT(*) as cnt FROM users u1
            WHERE EXISTS (
                SELECT 1 FROM users u2
                WHERE u2.id != u1.id
                AND ABS(TIMESTAMPDIFF(MINUTE, u1.created_at, u2.created_at)) <= 10
            )
        ");

        if ($quickSignups[0]->cnt > 0) {
            $signals[] = ['message' => $quickSignups[0]->cnt . ' accounts created within 10 min window'];
        }

        // Zero uploads after 48hrs
        $zeroUploads = DB::table('users')
            ->whereRaw('TIMESTAMPDIFF(HOUR, created_at, NOW()) > 48')
            ->whereRaw('(SELECT COUNT(*) FROM images WHERE images.user_id = users.id) = 0')
            ->count();

        if ($zeroUploads > 0) {
            $signals[] = ['message' => $zeroUploads . ' users have 0 uploads after 48 hours'];
        }

        return response()->json(['data' => $signals]);
    }
   public function userActivityLog(Request $request)
    {
                        $query = DB::table('ip_address_log as logs')
                        ->leftJoin('users as u', 'logs.user_id', '=', 'u.id')
                        ->select(
                            'logs.*',
                            'u.name',
                            'u.email'
                        )
                        ->latest();

                    // ✅ Dropdown filter
                    $map = [
                        'register' => 'register_success',
                        'login'    => 'login_success', // adjust if needed
                        'upload'   => 'guest_upload',
                    ];

                    if ($request->filled('action') && isset($map[$request->action])) {
                       $query->where('logs.Action', 'like', '%' . $map[$request->action] . '%');
                    }

                    // ✅ Optional: filter by user_id
                    if ($request->filled('user_id')) {
                        $query->where('logs.user_id', $request->user_id);
                    }

                    // ✅ Optional: filter by IP
                    if ($request->filled('ip')) {
                        $query->where('logs.IP_Addresses', $request->ip);
                    }

                    $logs = $query->get()->map(function ($log) {
                        return [
                            'id'         => $log->id,
                            'user_id'    => $log->user_id,
                            'username'   => $log->name ?? null,
                            'email'      => $log->email ?? null,
                            'ip'         => $log->IP_Addresses,
                            'action'     => $log->Action,
                            'date'       => $log->Date,
                            'created_at' => $log->created_at,
                        ];
                    });

                    return response()->json([
                        'status' => true,
                        'data'   => $logs
                    ]);


    }

    // ── Admin management (used by admin/AdminManagement.html) ──

    // List all admins (users.type = 1)
    public function admins()
    {
        $admins = DB::table('users')
            ->where('type', 1)
            ->select('id', 'username', 'name', 'email', 'last_login_at')
            ->orderBy('id')
            ->get();

        return response()->json(['status' => true, 'data' => $admins]);
    }

    // Add a new admin
    public function storeAdmin(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:100|unique:users,username',
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $id = DB::table('users')->insertGetId([
            'username'   => $request->username,
            'name'       => $request->name,
            'email'      => $request->email,
            'password'   => \Illuminate\Support\Facades\Hash::make($request->password),
            'type'       => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => true, 'message' => 'Admin added successfully', 'id' => $id], 201);
    }

    // Change an admin's username / name / email / (optional) password
    public function updateAdminCredentials(Request $request, $id)
    {
        $admin = DB::table('users')->where('id', $id)->where('type', 1)->first();
        if (!$admin) {
            return response()->json(['status' => false, 'message' => 'Admin not found'], 404);
        }

        $request->validate([
            'username' => 'required|string|max:100|unique:users,username,' . $id,
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $data = [
            'username'   => $request->username,
            'name'       => $request->name,
            'email'      => $request->email,
            'updated_at' => now(),
        ];

        if ($request->filled('password')) {
            $data['password'] = \Illuminate\Support\Facades\Hash::make($request->password);
        }

        DB::table('users')->where('id', $id)->update($data);

        return response()->json(['status' => true, 'message' => 'Admin credentials updated successfully']);
    }

    // Remove admin access (account is kept, demoted to normal user)
    public function removeAdmin(Request $request, $id)
    {
        if ((int) $request->user()->id === (int) $id) {
            return response()->json(['status' => false, 'message' => 'You cannot remove your own admin access'], 422);
        }

        if (DB::table('users')->where('type', 1)->count() <= 1) {
            return response()->json(['status' => false, 'message' => 'Cannot remove the last admin'], 422);
        }

        $updated = DB::table('users')->where('id', $id)->where('type', 1)
            ->update(['type' => 0, 'updated_at' => now()]);

        if (!$updated) {
            return response()->json(['status' => false, 'message' => 'Admin not found'], 404);
        }

        return response()->json(['status' => true, 'message' => 'Admin access removed successfully']);
    }
}