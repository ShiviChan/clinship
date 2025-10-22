@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row" id="search-results">
            <div class="col-md-8 col-md-offset-2">
                <div class="row" style="margin-top: 40px">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <h5 class="col-md-12 control-label"><strong>Total Records Found :</strong>
                                    {{ $clients->total() }}
                                </h5>
                            </div>
                        </div>
                        <div class="col-md-9">

                        </div>
                    </div>
                    <div class="panel panel-default panel-table">
                        <div class="panel-heading">
                            <div class="row">
                                <div class="col col-xs-6">
                                    <h3 class="panel-title">Edit Bank Details</h3>
                                </div>
                            </div>
                        </div>
                        <div class="panel-body">
                            <table class="table table-striped table-bordered table-list">
                                <thead>
                                    <tr>
                                        <th>S. No.</th>
                                        <th>Client</th>
                                        <th>Bank Name</th>
                                        <th>Account Number</th>
                                        <th><em class="fa fa-cog"></em></th>
                                    </tr>
                                </thead>

                                @forelse($clients as $client)
                                    <tbody>
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ strtoupper($client->username) }}</td>
                                            <td>{{ $client->bank }}</td>
                                            <td> {{ $client->account }}</td>
                                            <td><a class="btn btn-default" href="/edit-bank-details/{{ $client->id }}"><em
                                                        class="fa fa-pencil"></em></a></td>
                                        </tr>
                                    </tbody>
                                @empty
                                    <tbody>
                                        <tr>
                                            <td colspan="7">No Records.</td>
                                        </tr>
                                    </tbody>
                                @endforelse
                            </table>

                        </div>

                        <div class="panel-footer">
                            <div class="row">
                                <div class="col col-xs-4">Page {{ $clients->currentPage() }} of
                                    {{ $clients->lastPage() }}
                                </div>
                                <div class="col col-xs-8 pull-right">
                                    <ul class="pagination hidden-xs pull-right">
                                        {{ $clients->appends(request()->input())->links() }}
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div id="loader"></div>
        </div>
        <!--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>-->
        <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
        <script>
            //$.noConflict();  //Not to conflict with other scripts
            jQuery(document).ready(function($) {

                var getUrlParameter = function getUrlParameter(sParam) {
                    var sPageURL = decodeURIComponent(window.location.search.substring(1)),
                        sURLVariables = sPageURL.split('&'),
                        sParameterName,
                        i;

                    for (i = 0; i < sURLVariables.length; i++) {
                        sParameterName = sURLVariables[i].split('=');
                        if (sParameterName[0] === sParam) {
                            return sParameterName[1] === undefined ? true : sParameterName[1];
                        }
                    }
                };

                if (getUrlParameter('date_from')) {
                    var date_from = getUrlParameter('date_from');
                } else {
                    var date_from = new Date();
                }

                if (getUrlParameter('date_to')) {
                    var date_to = getUrlParameter('date_to');
                } else {
                    var date_to = new Date();
                }

                if (getUrlParameter('remit_date')) {
                    var remit_date = getUrlParameter('remit_date');
                } else {
                    var remit_date = new Date();
                }

                $('#datepicker_from').click(function() {
                    $('#datepicker_from').datepicker('show');
                });
                $('#datepicker_to').click(function() {
                    $('#datepicker_to').datepicker('show');
                });
                $('#datepicker_remit_date').click(function() {
                    $('#datepicker_remit_date').datepicker('show');
                });
                $("#datepicker_from").datepicker({
                    changeMonth: true,
                    changeYear: true,
                    dateFormat: 'yy-mm-dd',
                    defaultDate: new Date(),
                    showOn: 'button',
                    buttonImageOnly: true,
                    buttonImage: "/image/icons8-calendar.png",
                }).datepicker("setDate", date_from);

                $("#datepicker_to").datepicker({
                    changeMonth: true,
                    changeYear: true,
                    dateFormat: 'yy-mm-dd',
                    defaultDate: new Date(),
                    showOn: 'button',
                    buttonImageOnly: true,
                    buttonImage: "/image/icons8-calendar.png",
                }).datepicker("setDate", date_to);

                $("#datepicker_remit_date").datepicker({
                    changeMonth: true,
                    changeYear: true,
                    dateFormat: 'yy-mm-dd',
                    defaultDate: new Date(),
                    showOn: 'button',
                    buttonImageOnly: true,
                    buttonImage: "/image/icons8-calendar.png",
                }).datepicker("setDate", remit_date);
            });
        </script>
        <script>
            var timer;

            function up() {
                timer = setTimeout(function() {
                    var keywords = $('#search_box').val();
                    if (keywords.length > 0) {
                        $("#loading").show();
                        $.ajax({
                            url: 'ajax-search-codRemits',
                            method: 'GET',
                            data: {
                                keywords: keywords
                            }
                        }).done(function(response) {
                            $("#loading").hide();
                            $('#search-results').html(response);
                        });
                    }
                }, 500);
            }

            function down() {
                clearTimeout(timer);
            }

            function checkCount(elm) {
                var checkboxes = $(".checkbox-btn");
                var currentTextbox = 0;
                var selected = [];
                for (var i = 0; i < checkboxes.length; ++i) {
                    if (checkboxes[i].checked) {
                        currentTextbox = currentTextbox + parseFloat($(checkboxes[i]).closest('tr').children('td:eq(5)')
                            .text()) || 0;
                        selected.push(checkboxes[i].value);
                    }
                }
                $("[name=actual_remit]").val(currentTextbox);
                document.getElementById("total").innerHTML = selected.length;
            }
        </script>
        <script>
            //$.noConflict();  //Not to conflict with other scripts
            jQuery(document).ready(function($) {
                $('#customer_name').multiselect({
                    includeSelectAllOption: true,
                    maxHeight: 200,
                    buttonWidth: 200,
                    enableFiltering: true,
                    enableCaseInsensitiveFiltering: true,
                    //deselectAll:true
                });

                $('#to_branch').multiselect({
                    includeSelectAllOption: true,
                    maxHeight: 200,
                    buttonWidth: 200,
                    enableFiltering: true,
                    enableCaseInsensitiveFiltering: true,
                    //deselectAll:true
                });

                $('#current_status').multiselect({
                    includeSelectAllOption: true,
                    maxHeight: 200,
                    buttonWidth: 200,
                    enableFiltering: true,
                    enableCaseInsensitiveFiltering: true,
                    //deselectAll:true
                });

                /* $("button.multiselect").on("click", function () {
                   var opened = $(this).parent().hasClass("open");
                   if (! opened) {
                     $('.btn-group').addClass('open');
                     $("button.multiselect").attr('aria-expanded', 'true');
                   } else {
                     $('.btn-group').removeClass('open');
                     $("button.multiselect").attr('aria-expanded', 'false');
                   }
                 });*/

                $('.multiselect-container').css('padding', '0px 12px');
                $('.multiselect-selected-text').css('float', 'left');
                //Date time change css
                $('.ui-datepicker-trigger').css('float', 'right');
                $('.ui-datepicker-trigger').css('margin-top', '-34px');
                $('.ui-datepicker-trigger').css('margin-bottom', '20px');
                $('.ui-datepicker-trigger').css('height', '34px');
                $('.ui-datepicker-trigger').css('width', '25px');
                $('#checkAll').click(function() {
                    $('input:checkbox').prop('checked', this.checked);
                });
            });
        </script>
    @endsection
