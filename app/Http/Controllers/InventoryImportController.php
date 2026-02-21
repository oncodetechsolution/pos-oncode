<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Auth;
use App\Models\Tenant;
use Maatwebsite\Excel\Facades\Excel; 
use App\Imports\InventoryImport;      

class InventoryImportController extends Controller
{
    public function upload(Request $request)
    {
        // ... this method is correct and does not need to be changed.
        // It correctly uploads the file and stores it.
        Log::info('--- InventoryImportController@upload method entered. ---');

        try {
            // $request->validate([
            //     'file' => 'required|file|mimes:xlsx,csv|max:10240',
            // ]);

            // ✅ THE FIX: Change the validation rule to only accept 'csv'.
            // The backend logic for xlsx is still there, but validation will prevent it from being used.
            
            $request->validate([
                'file' => [
                    'required',
                    'file',
                    'max:10240',
                    function ($attribute, $value, $fail) {
                        $extension = strtolower($value->getClientOriginalExtension());
                        if ($extension !== 'csv') {
                            $fail('The ' . $attribute . ' must be a file of type: csv.');
                        }
                    },
                ],
            ]);

            $user = Auth::user();
            if (!$user || !$user->tenant_id) {
                Log::error('Could not resolve user or tenant_id during file upload.');
                return response()->json(['error' => 'Authentication error. Unable to identify tenant.'], 401);
            }
            
            $tenant = Tenant::where('tenant_id', $user->tenant_id)->first();

            if (!$tenant) {
                 Log::error("Tenant not found for tenant_id: {$user->tenant_id}");
                 return response()->json(['error' => 'Tenant account not found.'], 404);
            }

            $file = $request->file('file');
            
            // $path = $file->store('imports/' . $tenant->id);
            // ✅ THE FIX: Force the stored file extension to be .csv for consistency.
            $path = $file->storeAs('imports/' . $tenant->id, uniqid() . '.csv');

            Log::info("File for tenant ID {$tenant->id} successfully stored at: " . $path);

            //working one for xlsx
            // $fullPath = Storage::path($path);
            // $spreadsheet = IOFactory::load($fullPath);
            // $sheet = $spreadsheet->getActiveSheet();
            // $rawHeaders = $sheet->rangeToArray('A1:' . $sheet->getHighestColumn() . '1')[0] ?? [];

            // $cleanHeaders = [];
            // foreach ($rawHeaders as $header) {
            //     $trimmed = trim((string)$header);
            //     if (!empty($trimmed) && !in_array($trimmed, $cleanHeaders)) {
            //         $cleanHeaders[] = $trimmed;
            //     }
            // }

            //for csv only 
            $fullPath = Storage::path($path);

            /**
             * ✅ THE FINAL FIX:
             * Manually create a CSV reader and load the file with it.
             * This bypasses the faulty auto-detection of IOFactory::load().
             */
            $reader = IOFactory::createReader('Csv');

            // ✅ THE FINAL FIX: Set the input encoding and ignore the BOM.
            $reader->setInputEncoding('UTF-8');
            
            $spreadsheet = $reader->load($fullPath);
            
            $sheet = $spreadsheet->getActiveSheet();
            $rawHeaders = $sheet->rangeToArray('A1:' . $sheet->getHighestColumn() . '1')[0] ?? [];

            $cleanHeaders = [];
            foreach ($rawHeaders as $header) {
                $trimmed = trim((string)$header);
                if (!empty($trimmed) && !in_array($trimmed, $cleanHeaders)) {
                    $cleanHeaders[] = $trimmed;
                }
            }

            return response()->json([
                'success' => true,
                'headers' => $cleanHeaders,
                'file_path' => $path,
            ]);

        } catch (\Throwable $e) {
            // Log::error('InventoryImportController@upload Exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            // return response()->json(['error' => 'An unexpected server error occurred.'], 500);

            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return response()->json(['error' => $e->validator->errors()->first()], 422);
            }
            Log::error('InventoryImportController@upload Exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'An unexpected server error occurred while reading the file.'], 500);
        }
    }

    /**
     * ✅ THE FINAL FIX:
     * Run the import synchronously within the authenticated web request.
     * This completely bypasses the queue worker and its authentication context issues.
     */
    public function process(Request $request)
    {
        $request->validate([
            'file_path' => 'required|string',
            'mapping' => 'required|array',
            'mapping.item_code' => 'required|string',
            'mapping.name' => 'required|string',
        ]);

        $user = Auth::user();
        $tenant = Tenant::where('tenant_id', $user->tenant_id)->first();
        
        if (!$tenant) {
             return response()->json(['error' => 'Tenant account not found.'], 404);
        }

        $filePath = $request->input('file_path');
        $columnMapping = $request->input('mapping');

        if (!Storage::exists($filePath) || !str_starts_with($filePath, "imports/{$tenant->id}/")) {
            return response()->json(['error' => 'Invalid or unauthorized file path.'], 403);
        }
        
        try {
            // Run the import directly. The HasTenantScope trait will now work correctly
            // because we are in an authenticated request.
            $import = new InventoryImport($tenant->tenant_id, $columnMapping);
            // Excel::import($import, $filePath);

            // Add the third argument to explicitly tell the library to use the CSV reader.
            Excel::import($import, $filePath, null, \Maatwebsite\Excel\Excel::CSV);


            // Clean up the file after successful import
            Storage::delete($filePath);

            return response()->json([
                'message' => 'Import completed successfully!'
            ]);

        } catch (\Exception $e) {
            // Clean up the file even if the import fails
            Storage::delete($filePath);
            Log::error('Synchronous import failed: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred during the import process. Please check the file and try again.'], 500);
        }
    }
}