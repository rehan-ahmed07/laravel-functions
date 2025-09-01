<?php

namespace App\Http\Controllers\admin;

use App\Models\Topic;
use App\Models\Subject;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\Chapter;

class TopicController extends Controller
{
     public function list(Request $request){
        $data['pageTitle'] = 'Topic | '.site_title();
        $data['chapter_id'] = $request->id;
        $data['chapter'] = Chapter::find($request->id);
        return view('admin.topic.list', $data);
    }
    public function add(Request $request){
        $rules = [
            'chapter_id' => 'required',
            'title' => 'required|string',
            'description' => 'nullable|string',
        ];
         if (empty($request->id)) {
            $rules['pdf'] = 'nullable|mimes:doc,docx,ppt,pptx,xls,xlsx,csv,pdf|max:2048';
        }

        $validator = Validator::make($request->all(), $rules);

        if($validator->fails($rules)){
            $errors = $validator->errors()->all();
            return response()->json(['type'=>'error', 'text' => $errors]);
        }

        $isNewTopic = empty($request->id);
        if ($isNewTopic) {
            $topic = new Topic();
        } else {
            $topic = Topic::find($request->id);
            if (!$topic) {
                return response()->json(['type' => 'error', 'text' => 'Topic Not Found']);
            }
        }  
        
        $topic->chapter_id = $request->chapter_id;
        $topic->title = $request->title;
        $topic->description = $request->description;
       
        if ($request->hasFile('pdf')) {
            // Handle old pdf deletion if this is an update
            $old_pdf_path = public_path('manual_storage/'.$topic->pdf);
            if (file_exists($old_pdf_path)) {
                @unlink($old_pdf_path);
            }
        
            $destinationPath = public_path('manual_storage/topic/');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $img_file = $request->file('pdf');
            $img_filename = time() . '_' . $img_file->getClientOriginalName();
            $img_file->move($destinationPath, $img_filename);
            $topic->pdf = 'topic/' . $img_filename;
        }
        $topic->save();

        return response()->json(['type' => 'success', 'text' => $isNewTopic ? 'Topic Created Successfully' : 'Topic Updated Successfully']);    
        
    }
    public function edit(Request $request){
        $data = Topic::where('id', $request->id)->first();
        return response()->json($data);
    }
    public function fetchAllList(Request $request){
        $draw = intval($request->input("draw"));
        $start = intval($request->input("start"));
        $length = intval($request->input("length"));
        $search = trim(strip_tags($request->input("search.value")));
        // Default ordering values
        $orderColumnIndex = 0;  // Default column index (0 for 'name')
        $orderDirection = 'desc';  // Default direction

        // Check if order is set and valid
        if (!empty($request->order)) {
            $order = $request->order[0];
            $orderColumnIndex = $order['column'];
            $orderDirection = $order['dir'];
        }

        $searchableColumns = ['chapters.title', 'topics.title'];
        $orderableColumns = ['chapters.title', 'topics.title', 'topics.id', 'topics.description', ''];

        $query = Topic::select('topics.*', 'chapters.title as chapter_title')
                ->leftJoin('chapters', 'topics.chapter_id', '=', 'chapters.id')
                ->where('topics.chapter_id', $request->chapter_id)->orderBy('id', 'asc');

        if (!empty($search)) {
            $query->where(function ($q) use ($search, $searchableColumns) {
                foreach ($searchableColumns as $column) {
                    $q->orWhere($column, 'like', "%$search%");
                }
            });
        }

        $recordsTotal = $query->count();
        $query->orderBy($orderableColumns[$orderColumnIndex], $orderDirection);
        $query->skip($start)->take($length);
        $data = $query->get();

        $formattedData = [];
        foreach ($data as $row) {
            $subArray = [];
            $subArray[] = "<div class='wrap'><p class='mb-0'>" . $row->title . "</p></div>";
            // $documentUrl = asset('manual_storage/' . $row->pdf);
            //  $subArray[] = "<div><a href='$documentUrl' target='_blank' class='btn btn-sm btn-info'>View</a></div>";
            $subArray[] = "<div class='wrap'><p class='mb-0'>" . strip_tags($row->description) . "</p></div>";
            $subArray[] = "<div><p class='mb-0'>" . $row->pdfs->count() . "</p></div>";
            $subArray[] = formatDate($row->created_at);
            $checked = $row->status == 0 ? "" : "checked";
            $status_btn = "<div class='switch on_off'><label class='mb-0'><input type='checkbox' ".$checked." id='".$row->id."_status' onclick=updateStatus(" . $row->id . ")><span></span></label></div>";
            $edit_btn = "<button class='btn btn-sm btn-primary fs_13' onclick='openTopicForm(" . $row->id . ")'> Edit</button>";
            $pdf_btn = "<a href='" . route('admin_pdf_list', ['topic_id' => $row->id]) . "' class='btn btn-sm btn-primary fs_13'> View All PDF</a>";
            $delete_btn = "<button class='btn btn-sm btn-danger fs_13' onclick='topicDelete(" . $row->id . ")'> Delete</button>";
            $subArray[] = "<div class='d-flex align-items-center gap-2'>" . $status_btn . $pdf_btn . $edit_btn . $delete_btn . "</div>";

            $formattedData[] = $subArray;
        }

        $output = [
            "draw" => $draw,
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsTotal,
            "data" => $formattedData
        ];

        return response()->json($output);
    }
    public function updateStatus(Request $request){
        $topic = Topic::find($request->id); 
        if ($topic) {
            $topic->status = $request->status;
            $topic->save();
            return response()->json(['type' => 'success', 'text' => 'Status Updated successfully']);
        } else {
            return response()->json(['type' => 'error', 'text' => 'Topic Not Found']);
        }
    }
    public function delete(Request $request){
        $topic = Topic::find($request->id);
        $old_pdf = public_path('manual_storage/'.$topic->pdf);
        if (file_exists($old_pdf)) {
            @unlink($old_pdf);
        }
        $topic->delete();
        return response()->json(array('type'=>'success', 'text'=>'Topic Successfully Deleted'));
    }

    /**
     * Bulk upload topics via CSV. Expected CSV columns: title (required), description (optional), pdf_filename (optional)
     * Chapter id must be passed as 'chapter_id' in the request (hidden input in the page).
     */
    public function bulkUpload(Request $request){
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required|exists:chapters,id',
            'file' => 'required|file'
        ]);

        if($validator->fails()){
            return response()->json(['type'=>'error','text'=>$validator->errors()->all()]);
        }

        // Prefer maatwebsite/excel if available
        if (class_exists('\Maatwebsite\Excel\Facades\Excel')) {
            try {
                $import = new \App\Imports\TopicsImport($request->chapter_id);
                \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('file'));
                $results = $import->getResults();
                return response()->json(['type' => 'success', 'text' => "Bulk upload finished. Created: {$results['created']}. Errors: " . count($results['errors']), 'errors' => $results['errors']]);
            } catch (\Exception $e) {
                return response()->json(['type' => 'error', 'text' => 'Import failed: '.$e->getMessage()]);
            }
        }

        // Fallback to simple CSV parsing if package not installed
        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return response()->json(['type'=>'error','text'=>'Unable to open uploaded file']);
        }

        $header = fgetcsv($handle);
        if (!$header) {
            return response()->json(['type'=>'error','text'=>'CSV file appears empty']);
        }

        // Normalize headers
        $cols = array_map(function($v){ return strtolower(trim($v)); }, $header);

        $created = 0;
        $errors = [];
        $rowNumber = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $data = array_combine($cols, $row);
            if ($data === false) {
                $errors[] = "Row {$rowNumber}: column count mismatch";
                continue;
            }

            $title = isset($data['title']) ? trim($data['title']) : '';
            $description = isset($data['description']) ? trim($data['description']) : null;
            $pdf_filename = isset($data['pdf_filename']) ? trim($data['pdf_filename']) : null;

            if (empty($title)) {
                $errors[] = "Row {$rowNumber}: title is required";
                continue;
            }

            $topic = new Topic();
            $topic->chapter_id = $request->chapter_id;
            $topic->title = $title;
            $topic->description = $description;

            if ($pdf_filename) {
                $pdf_path = public_path('manual_storage/topic/' . $pdf_filename);
                if (file_exists($pdf_path)) {
                    $topic->pdf = 'topic/' . $pdf_filename;
                } else {
                    $errors[] = "Row {$rowNumber}: PDF file not found on server - {$pdf_filename}";
                }
            }

            try {
                $topic->save();
                $created++;
            } catch (\Exception $e) {
                $errors[] = "Row {$rowNumber}: failed to save ({$e->getMessage()})";
            }
        }

        fclose($handle);

        return response()->json(['type' => 'success', 'text' => "Bulk upload finished. Created: {$created}. Errors: " . count($errors), 'errors' => $errors]);
    }
}
