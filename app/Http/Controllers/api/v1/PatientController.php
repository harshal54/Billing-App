<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Models\PatientDetails;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PatientController extends BaseApiController
{
    public function addPatient(Request $req)
    {
        $v = Validator::make($req->all(), [
            'hospital_ur_no' => 'nullable|max:255',
            'patient_name' => 'required|max:255',
            'dob' => 'nullable',
            'location' => 'nullable|max:500',
            // 'gender' => 'required|in:male,female,other',
            'medicare_no' => 'nullable|max:255',
            'health_fund' => 'nullable|max:255',
            'health_fund_membership_no' => 'nullable|max:255',
        ]);
        if ($v->fails()) {
            $firstError = collect($v->errors()->all())->first();
            return $this->sendError($firstError, [], 422);
        }

        $user = Auth::user();
        try {
            $patient = new PatientDetails();
            $patient->user_id = $user->id;
            $patient->hospital_ur_number = $req->hospital_ur_no;
            $patient->patient_name = $req->patient_name;
            $patient->location = $req->location;
            // $patient->dob = Carbon::createFromFormat('d-m-Y', $req->dob)->format('Y-m-d');
            $patient->dob = $req->dob;
            // $patient->gender = $req->gender;
            $patient->medicare_number = $req->medicare_no;
            $patient->health_fund = $req->health_fund;
            $patient->health_fund_membership_number = $req->health_fund_membership_no;
            $patient->save();
            return $this->sendResponse([$patient],'patient detials saved successfully.');
        } catch (Exception $e) {
            Log::error("Error while saving patient details: ",[$e->getMessage()]);
            return $this->sendError([],'Something Went Wrong.',500);
        }
    }
}
