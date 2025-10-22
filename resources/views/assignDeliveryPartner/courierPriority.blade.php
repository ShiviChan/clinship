@extends('layouts.app')

@section('content')
    <!--<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>-->
    <!-- Use jQuery 3.1.1 -->
    <script src="https://code.jquery.com/jquery-3.1.1.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet"/>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <style>
        .courier-list {
            width: 300px;
            margin: 20px auto;
            padding: 0;
        }
        .courier-list li {
            list-style-type: none;
            padding: 10px;
            margin: 5px 0;
            background-color: #f2f2f2;
            border: 1px solid #ddd;
            cursor: move;
            transition: background-color 0.3s;
        }
        .ui-sortable-helper {
            background-color: #d1e7dd !important; /* Highlight color when dragging */
        }
        .buttons {
            margin-top: 20px;
            text-align: center;
        }
        .buttons button {
            padding: 10px 15px;
            margin: 5px;
            cursor: pointer;
        }
        #saveOrder {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
        }
        #saveOrder:hover {
            background-color: #45a049;
        }
    </style>
    <div class="container-fluid" style="margin-top:110px;">
        <div id="page-wrapper" class="page-wrapper-cls">
            <div id="page-inner">

                <div class="row">
                    <div class="col-md-12">
                        <div>

                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    Courier List
                                </div>
                                <div class="panel-body">
                                    <ul class="courier-list" id="sortable">
                                        @foreach ($couriers as $courier)
                                          <li data-position="{{ $courier->position }}" data-id="{{ $courier->id }}" data-name="{{ $courier->name }}">{{ $courier->name }}</li>
                                        @endforeach
                                    </ul>
                                    <div class="buttons">
                                        <button id="saveOrder">Save Order</button>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
    <script>
    var jq311 = jQuery.noConflict(true);
    
    jq311.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': jq311('meta[name="csrf-token"]').attr('content')
        }
    });

    jq311(document).ready(function () {
        jq311("#sortable").sortable({
            placeholder: "ui-state-highlight",
            start: function (event, ui) {
                ui.item.addClass("ui-sortable-helper");
            },
            stop: function (event, ui) {
                ui.item.removeClass("ui-sortable-helper");
            }
        });
        jq311("#sortable").disableSelection();

        jq311('#saveOrder').click(function () {
            var order = [];
            jq311('#sortable li').each(function (index) {
                var id = jq311(this).data('id');
                var name = jq311(this).data('name');
                var position = index + 1;
                order.push({ id: id, name: name, position: position });
            });
            
            // console.log(order);

            jq311.ajax({
                url: 'ajax-save-courier-order', // Replace this with your PHP file
                method: 'POST',
                data: { order: order },
                success: function (response) {
                    // Show a toaster notification on success
                    toastr.options = {
                          "closeButton": true,
                          "debug": false,
                          "newestOnTop": false,
                          "progressBar": true,
                          "positionClass": "toast-bottom-center",
                          "preventDuplicates": false,
                          "onclick": null,
                          "showDuration": "300",
                          "hideDuration": "1000",
                          "timeOut": "3000",
                          "extendedTimeOut": "1000",
                          "showEasing": "swing",
                          "hideEasing": "linear",
                          "showMethod": "fadeIn",
                          "hideMethod": "fadeOut"
                        }
                    toastr.success('Courier order saved successfully!', 'Success', { timeOut: 3000 });
                },
                error: function (xhr, status, error) {
                    // Show a toaster notification on error
                    toastr.options = {
                          "closeButton": true,
                          "debug": false,
                          "newestOnTop": false,
                          "progressBar": true,
                          "positionClass": "toast-bottom-center",
                          "preventDuplicates": false,
                          "onclick": null,
                          "showDuration": "300",
                          "hideDuration": "1000",
                          "timeOut": "5000",
                          "extendedTimeOut": "1000",
                          "showEasing": "swing",
                          "hideEasing": "linear",
                          "showMethod": "fadeIn",
                          "hideMethod": "fadeOut"
                        }
                    toastr.error('An error occurred while saving the order: ' + error, 'Error', { timeOut: 5000 });
                }
            });
        });
    });
</script>

@endsection
