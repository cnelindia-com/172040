<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Country;
use Illuminate\Support\Facades\Log;

class CountryController extends Controller
{
    // Fetch all countries (with optional search)
    public function index(Request $request)
    {
        try {
            Log::info('CountryController@index called', [
                'ip' => request()->ip(),
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'search' => $request->search ?? null,
                'timestamp' => now()->toDateTimeString()
            ]);

            $countries = Country::query()

                /* 🔍 LIKE SEARCH (case-insensitive) */
                ->when($request->filled('search'), function ($q) use ($request) {
                    $search = strtolower(trim($request->search));
                    $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"]);
                })

                ->orderBy('name')
                ->get();

            Log::info('Countries fetched successfully', [
                'count' => $countries->count(),
                'timestamp' => now()->toDateTimeString()
            ]);

            return response()->json([
                'status' => true,
                'data' => $countries,
            ]);

        } catch (\Exception $e) {
            Log::error('Error in CountryController@index', [
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'error_trace' => $e->getTraceAsString(),
                'timestamp' => now()->toDateTimeString()
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    // Fetch country by ID with states
    public function show($id)
    {
        try {
            Log::info('CountryController@show called', [
                'country_id' => $id,
                'ip' => request()->ip(),
                'url' => request()->fullUrl(),
                'user_agent' => request()->userAgent(),
                'timestamp' => now()->toDateTimeString()
            ]);

            $country = Country::with('states')->find($id);

            if (!$country) {
                Log::warning('Country not found', [
                    'country_id' => $id,
                    'timestamp' => now()->toDateTimeString()
                ]);

                return response()->json([
                    'status' => false,
                    'message' => 'Country not found'
                ], 404);
            }

            Log::info('Country fetched successfully', [
                'country_id' => $id,
                'country_name' => $country->name,
                'states_count' => $country->states ? $country->states->count() : 0,
                'timestamp' => now()->toDateTimeString()
            ]);

            return response()->json([
                'status' => true,
                'data' => $country
            ]);

        } catch (\Exception $e) {
            Log::error('Error in CountryController@show', [
                'country_id' => $id,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'error_trace' => $e->getTraceAsString(),
                'timestamp' => now()->toDateTimeString()
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
