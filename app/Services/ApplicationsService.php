<?php

namespace App\Services;

use App\Models\Position;
use App\Models\PositionApplication;
use App\TableFiltersHelperFunctions;
use App\Traits\SendsEmail;
use App\Traits\SyncsToGoogleSheet;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ApplicationsService
{
    use TableFiltersHelperFunctions, SendsEmail, SyncsToGoogleSheet;
    // Your service logic goes here

    /**
     * Filter applications by submission date
     * 
     * @param string $date Date in Y-m-d format
     * @return array Filtered applications or error message
     */
    
    /**
     * Retrieves all applications from the database or a specific application.
     *
     * @param \Illuminate\Http\Request $request Contains 'page' and 'per_page' parameters.
     * @param int $id The id of the application to retrieve.
     * @return array Applications data, pagination information, or error messages.
     * @throws \Exception
     */
    public function getApplications($request): array
    {
        try {
            // Log::info("message");
            // echo "message";
            // dd('ss');
            $submissionDate = $request->input('submission_date');
            $status = $request->input('status');
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            $id = $request->input('id');
            $request->validate([
                'id' => 'sometimes|integer|exists:position_applications,id',
            ]);

            if ($id) {
                $application = PositionApplication::with(['position' => function ($query) {
                    $query->select('id', 'title');
                }])->find($id);
            } else {
                $application = PositionApplication::with(['position' => function ($query) {
                    $query->select('id', 'title');
                }]);
                // if ($submissionDate) {

                //     $filteredApplications = $this->submissionDateFilter($application, $submissionDate, 'position');
                //     if (!$filteredApplications['success']) {
                //         return $filteredApplications;
                //     }
                //     $application = $filteredApplications['data'];
                    
                // }
                if($startDate){
                    $filteredApplications = $this->startDateFilter($application, $startDate);
                    if (!$filteredApplications['success']) {
                        return $filteredApplications;
                    }
                    $application = $filteredApplications['data'];
                }
                if($endDate){
                    $filteredApplications = $this->endDateFilter($application, $endDate);
                    if (!$filteredApplications['success']) {
                        return $filteredApplications;
                    }
                    $application = $filteredApplications['data'];
                }
                if ($status) {
                    $filteredApplications = $this->statusFilter($application, $status);
                    if (!$filteredApplications['success']) {
                        return $filteredApplications;
                    }
                    $application = $filteredApplications['data'];
                }
                
                $application = $application->latest()->paginate(10);
            }

            return [
                'success' => true,
                'data' => $application,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    /**
     * Updates the status of an application in the database.
     *
     * @param \Illuminate\Http\Request $request Contains 'id' and 'status' parameters.
     * @return array Application data, or error messages.
     * @throws \Exception
     * @throws \ValidationException
     */
    public function updateApplicationStatus($request): array
    {
        try {
            $id = $request->input('id');
            $status = $request->input('status');

            $request->validate([
                'id' => 'required|integer|exists:position_applications,id',
                'status' => 'required|in:Hired,Rejected,Pending,Needs Assignment,Missing Documents,Missing Preferences,In Training,Interview',
            ]);

            $application = PositionApplication::find($id);

            $application->status = $status;
            $application->save();

            return [
                'success' => true,
                'data' => $application,
                'message' => 'Application status updated successfully'
            ];
        } catch (\Illuminate\Validation\ValidationException $e) {
            return [
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors() // This ensures errors are an array
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    /**
     * Deletes an application from the database.
     *
     * @param \Illuminate\Http\Request $request Contains 'id' parameter.
     * @return array Application data, or error messages.
     * @throws \Exception
     * @throws \Illuminate\Validation\ValidationException
     * */
    public function deleteApplication($request): array
    {
        try {
            $id = $request->input('id');

            $request->validate([
                'id' => 'required|integer|exists:position_applications,id',
            ]);

            $application = PositionApplication::find($id);
            $application->delete();

            return [
                'success' => true,
                'data' => $application,
            ];
        } catch (\Illuminate\Validation\ValidationException $e) {
            return [
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors() // This ensures errors are an array
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Creates a new application in the database.
     *
     * @param \Illuminate\Http\Request $request Contains 'position_id', 'name', 'email', 'phone', 'resume', 'cover_letter' parameters.
     * @return array Application data, or error messages.
     * @throws \Exception
     * @throws \Illuminate\Validation\ValidationException
     */

    public function createApplication($request)
    {
        try {
            // We could make the FE sends position id, and validate on it like thie 
            // 'id' => 'required|integer|exists:applications,id',
            $request->validate([
                'position' => 'required|string|max:255',
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'required|string|max:255',
                'resume' => 'required|file|mimes:pdf,doc,docx|max:2048',
                'message' => 'nullable|string',
                'zip' => 'nullable|string|max:255',
                'city' => 'nullable|string|max:255',
                'state' => 'nullable|string|max:255',
                'license_status' => 'nullable|string|max:255',
                'years_experience' => 'nullable|string|max:255',
                'preferred_setting' => 'nullable|string|max:255',
                'employment_type' => 'nullable|string|max:255',
                'start_date' => 'nullable|date',
                'visa_type' => 'nullable|string|max:255',
            ]);

            $position = Position::where('title', $request->position)->first();
            if (!$position) {
                return [
                    'success' => false,
                    'message' => 'Position not found'
                ];
            }

            $drive = new GoogleDrive;
            // dd($request->resue)
            $link = $drive->upload($request->resume);
            $application = PositionApplication::create([
                'position_id' => $position->id,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'resume' => $link,
                // 'resume' => 'nth',
                'message' => $request->message,
                'zip' => $request->zip,
                'city' => $request->city,
                'state' => $request->state,
                'license_status' => $request->license_status,
                'years_experience' => $request->years_experience,
                'preferred_setting' => $request->preferred_setting,
                'employment_type' => $request->employment_type,
                'start_date' => $request->start_date,
                'visa_type' => $request->visa_type,
            ]);
            $application->position = $position->title;
            $application->address = $position->address;
            // dd($application);

            $this->sendApplicationSubmittedEmail($request->email, $application);

            // Column order of the "applications" tab; keep the sheet's header row in sync.
            $this->syncToGoogleSheet('applications', [
                $application->id,
                $application->created_at?->toDateTimeString(),
                $position->title,
                $application->name,
                $application->email,
                $application->phone,
                $application->city,
                $application->state,
                $application->zip,
                $application->license_status,
                $application->years_experience,
                $application->preferred_setting,
                $application->employment_type,
                $application->start_date,
                $application->message,
                $application->resume,
                $application->visa_type, // added last so the earlier columns keep their place
            ]);

            return [
                'success' => true,
                'data' => $application,
                'message' => 'Application created successfully'
            ];
        } catch (\Illuminate\Validation\ValidationException $e) {
            return [
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors() // This ensures errors are an array
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
