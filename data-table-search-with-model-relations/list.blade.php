@extends('admin.layout.app')
@section('content')
    <div class="content px-0">
        <div class="container-fluid">
            <div class="card m-b-30">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="mt-0 header-title">All Placed Student</h4>
                        </div>
                        <a href="{{ route('admin.placed_student.create') }}"
                            class="btn btn-primary waves-effect waves-light">Add
                            New</a>
                    </div>
                    <hr class="mb-0">
                    <div class="table-rep-plugin mx-n3">
                        <div class="table-responsive b-0" data-pattern="priority-columns">
                            <table id="myDataTable" class="table table-bordered" cellspacing="0" width="100%">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Name</th>
                                        <th>Course</th>
                                        <th>Designation</th>
                                        <th>Home Status</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('customJs')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.3/css/dataTables.dataTables.css" />
    <script src="https://cdn.datatables.net/2.1.3/js/dataTables.js"></script>
    <script>
        //Load Datatable
        function reload_data_table(ele) {
            $(ele).DataTable().ajax.reload();
        }

        function lolad_datatable() {
            $('#myDataTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [10, 20, 50, 100, 200],
                "language": {
                    "lengthMenu": '_MENU_',
                    "sSearch": "",
                    "searchPlaceholder": "Search by name, course..."
                },
                "processing": true,
                "serverSide": true,
                "ajax": {
                    url: "{{ route('admin.placed_student.fetchAllList') }}",
                    type: "POST",
                    // You must send the CSRF token with POST requests in Laravel
                    data: {
                        _token: "{{ csrf_token() }}"
                    }
                },
                // **FIX: Define columns to match server-side data keys**
                "columns": [{
                        "data": "image",
                        "name": "image",
                        "orderable": false,
                        "searchable": false
                    },
                    {
                        "data": "name",
                        "name": "name"
                    },
                    {
                        "data": "course",
                        "name": "course"
                    },
                    {
                        "data": "designation",
                        "name": "designation"
                    },
                    {
                        "data": "home_status",
                        "name": "home_status",
                        "orderable": false,
                        "searchable": false
                    },
                    {
                        "data": "status",
                        "name": "status",
                        "orderable": false,
                        "searchable": false
                    },
                    {
                        "data": "action",
                        "name": "action",
                        "orderable": false,
                        "searchable": false
                    }
                ],
                "order": [
                    [3, 'desc'] // Default order by designation descending
                ],
            });
        }
        $(document).ready(function(e) {
            lolad_datatable();
        });

        function updateStatus(id) {
            event.preventDefault();
            webinaFire({
                icon: "question",
                title: "Are you sure to change status?",
                acceptButton: "Yes, change it!",
                cancelButton: "Cancel",
                message: "",
                accept: function() {
                    if ($("#" + id + "_status").is(":checked")) {
                        var status = 0;
                    } else {
                        var status = 1;
                    }
                    $.ajax({
                        url: "{{ route('admin.placed_student.status') }}",
                        method: 'POST',
                        data: {
                            id: id,
                            status: status
                        },
                        dataType: 'JSON',
                        success: function(data) {
                            webinaToast({
                                type: data.type,
                                message: data.text
                            });
                            if (data.type == 'success') {
                                reload_data_table("#myDataTable");
                            }
                        }
                    });
                }
            });
        }

        function updateHomeStatus(id) {
            event.preventDefault();
            webinaFire({
                icon: "question",
                title: "Are you sure to Show In Home Page?",
                acceptButton: "Yes, change it!",
                cancelButton: "Cancel",
                message: "",
                accept: function() {
                    if ($("#" + id + "_status").is(":checked")) {
                        var home_status = 0;
                    } else {
                        var home_status = 1;
                    }
                    $.ajax({
                        url: "{{ route('admin.placed_student.home.status') }}",
                        method: 'POST',
                        data: {
                            id: id,
                            home_status: home_status
                        },
                        dataType: 'JSON',
                        success: function(data) {
                            webinaToast({
                                type: data.type,
                                message: data.text
                            });
                            if (data.type == 'success') {
                                reload_data_table("#myDataTable");
                            }
                        }
                    });
                }
            });
        }

        function deletePlacedStudent(id) {
            event.preventDefault();
            webinaFire({
                icon: "question",
                title: "Are you sure to Delete?",
                acceptButton: "Yes, Delete it!",
                cancelButton: "Cancel",
                message: "",
                accept: function() {
                    $.ajax({
                        url: "{{ route('admin.placed_student.delete') }}",
                        type: 'delete',
                        data: {
                            id: id
                        },
                        dataType: 'json',
                        success: function(data) {
                            webinaToast({
                                type: data.type,
                                message: data.text
                            });
                            if (data.type == 'success') {
                                $(".active_row").fadeOut(400, function() {
                                    $(this).remove();
                                });
                            }
                        }
                    });
                }
            });
        }
    </script>
@endsection
