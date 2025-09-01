<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\PlacedStudent;
use App\Models\User;
use Illuminate\Support\Facades\Validator;

class PlacedStudentController extends Controller
{
    public function index()
    {
        $data['pageTitle'] = 'Placed Student | NABO DIGANTA TECHNOLOGY AND VOCATIONAL BOARD';
        $data['users'] = User::where('status', 1)->get();
        return view('admin.placed-student.create', $data);
    }
    public function addEdit(Request $request)
    {
        $rules = [];
        $rules['user_id'] = 'required';
        $rules['designation'] = 'required|string';

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails($rules)) {
            $errors = $validator->errors()->all();
            return response()->json(['type' => 'error', 'text' => $errors]);
        }

        $isNewPlacedStudent = empty($request->id);
        if ($isNewPlacedStudent) {
            $placedStudent = new PlacedStudent();
        } else {
            $placedStudent = PlacedStudent::find($request->id);
            if (!$placedStudent) {
                return response()->json(['type' => 'error', 'text' => 'Placed Student Not Found']);
            }
        }

        $placedStudent->user_id = $request->user_id;
        $placedStudent->designation = $request->designation;
        $placedStudent->description = $request->description;
        $placedStudent->save();
        return response()->json(['type' => 'success', 'text' => $isNewPlacedStudent ? 'User Created Successfully' : 'User Updated Successfully']);

    }
    public function edit(Request $request)
    {
        $data = PlacedStudent::where('id', $request->id)->first();
        return response()->json($data);
    }
    public function list()
    {
        $data['pageTitle'] = 'Placed Student | NABO DIGANTA TECHNOLOGY AND VOCATIONAL BOARD';
        return view('admin.placed-student.list', $data);
    }
    public function fetchAllList(Request $request)
    {
        $draw = intval($request->input("draw"));
        $start = intval($request->input("start"));
        $length = intval($request->input("length"));
        $search = trim(strip_tags($request->input("search.value")));
        $orderColumnIndex = intval($request->input("order.0.column"));
        $orderDirection = $request->input("order.0.dir", 'asc');

        // Base query with eager loading
        $query = PlacedStudent::with(['user.course']);

        // **FIX 2: Get total records count BEFORE filtering**
        $recordsTotal = $query->count();

        // **FIX 1: Apply correct search logic for all desired fields**
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                // Search on the PlacedStudent model's 'designation' column
                $q->orWhere('designation', 'like', "%$search%");

                // Search on the related user's 'name'
                $q->orWhereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%$search%");
                });

                // Search on the nested course's 'title'
                $q->orWhereHas('user.course', function ($courseQuery) use ($search) {
                    $courseQuery->where('title', 'like', "%$search%");
                });
            });
        }

        // **FIX 2: Get filtered records count AFTER filtering**
        $recordsFiltered = $query->count();

        // **FIX 3: Handle ordering safely**
        $columns = ['image', 'name', 'course', 'designation', 'home_status', 'status', 'action'];
        $orderColumnName = $columns[$orderColumnIndex] ?? 'id'; // Get column name from index

        // Only allow ordering on actual database columns to prevent errors
        if ($orderColumnName === 'designation') {
            $query->orderBy($orderColumnName, $orderDirection);
        } else {
            // Default order for non-sortable or related columns
            $query->orderBy('id', 'DESC');
        }

        // Apply pagination and get the results
        $data = $query->skip($start)->take($length)->get();

        $formattedData = [];
        foreach ($data as $row) {
            // Using optional() helper to prevent errors if user or course is missing
            $photoUrl = optional($row->user)->photo ? asset('manual_storage/' . $row->user->photo) : asset('images/default-avatar.png');
            $userName = optional($row->user)->name ?? 'N/A';
            $courseTitle = optional(optional($row->user)->course)->title ?? 'N/A';

            // **FIX 4: Use associative array for clarity and robustness**
            $formattedData[] = [
                "image" => "<div class='img'><img src='" . $photoUrl . "' alt='User Photo'></div>",
                "name" => "<div><h6 class='mb-0'><b>" . $userName . "</b></h6></div>",
                "course" => "<div><h6 class='mb-0'><b>" . $courseTitle . "</b></h6></div>",
                "designation" => "<div><h6 class='mb-0'><b>" . $row->designation . "</b></h6></div>",
                "home_status" => "<div><label class='d-flex align-items-center justify-content-center mb-0'><input id='" . $row->id . "_home_status' type='checkbox' " . ($row->home_status == 1 ? "checked" : "") . " onclick='updateHomeStatus(" . $row->id . ")'><span class='fs_13 pl-0'></span></label></div>",
                "status" => "<div><label class='d-flex align-items-center justify-content-center mb-0'><input id='" . $row->id . "_status' type='checkbox' " . ($row->status == 1 ? "checked" : "") . " onclick='updateStatus(" . $row->id . ")'><span class='fs_13 pl-0'></span></label></div>",
                "action" => "<div class='action_btn'>
                                <a href='" . route('admin.placed_student.create', ['id' => $row->id]) . "' class='btn btn-sm btn-success fs_13'><i class='fa fa-edit'></i> Edit</a>
                                &nbsp;
                                <button class='btn btn-sm btn-danger fs_13' onclick='deletePlacedStudent(" . $row->id . ")'><i class='fa fa-trash'></i> Delete</button>  
                            </div>"
            ];
        }

        $output = [
            "draw" => $draw,
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data" => $formattedData
        ];

        return response()->json($output);
    }
    public function updateStatus(Request $request)
    {
        $placedStudent = PlacedStudent::find($request->id);
        if ($placedStudent) {
            $placedStudent->status = $request->status;
            $placedStudent->save();
            return response()->json(['type' => 'success', 'text' => 'Status Updated successfully']);
        } else {
            return response()->json(['type' => 'error', 'text' => 'Placed Student Not Found']);
        }
    }
    public function updateHomeStatus(Request $request)
    {
        $placedStudent = PlacedStudent::find($request->id);
        if ($placedStudent) {
            $placedStudent->home_status = $request->home_status;
            $placedStudent->save();
            return response()->json(['type' => 'success', 'text' => 'Status Updated successfully']);
        } else {
            return response()->json(['type' => 'error', 'text' => 'Placed Student Not Found']);
        }
    }
    public function delete(Request $request)
    {
        $placedStudent = PlacedStudent::find($request->id);
        $placedStudent->delete();
        return response()->json(array('type' => 'success', 'text' => 'Placed Student Successfully Deleted'));
    }
}
