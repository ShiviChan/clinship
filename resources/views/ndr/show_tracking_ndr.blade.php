@extends('layouts.app')
@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="{{asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js')}}"></script>


<div class="row">
    <div class="col-xs-8 col-xs-offset-4">
        <img id="loading" src="{{URL::asset('/image/loading-dash.gif')}}" style="display:none" alt="Loading..." height="200" width="250">
    </div>
</div>
<div class="row" id="search-results">
    <div class="col-md-8 col-md-offset-2">
        <div id="page-wrapper" class="page-wrapper-cls">
            <div id="page-inner">
                <div class="row">
                    <div class="col-md-12">
                        <div>

                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    NDR Tracking
                                </div>
                                <div class="panel-body">

                                    @if (Session::has('success_message'))
                                    <div class="alert alert-success"><em> {!! session('success_message') !!}</em></div>
                                    @endif

                                    @if (Session::has('error_message'))
                                    <div class="alert alert-danger"><em> {!! session('error_message') !!}</em></div>
                                    @endif

                                    <form class="form-horizontal" role="form" method="POST" action="/ndr/show_tracking_ndr">
                                        {{ csrf_field() }}
                                        <div class="form-group">
                                            <label class="col-md-4 control-label" for="exampleInputEmail1">Enter AWB</label>
                                            <div class="col-md-6">
                                                <textarea name="trackingdata" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybillororderno" class="form-control" style="height:100px;width:450px;" required>@if (isset($_POST['trackingdata'])){{trim($_POST['trackingdata'])}}@endif</textarea>
                                            </div>
                                            <br>
                                            <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4" style="color:Red;visibility:hidden;">Enter AWB</span>
                                        </div>
                                        <div class="form-group">
                                            <div class="col-md-6 col-md-offset-4">
                                                <input type="submit" formaction="show_tracking_ndr" name="" value="Search Shipment" id="" class="btn btn-info">
                                                &nbsp;&nbsp;&nbsp;&nbsp;
                                                <input type="submit" formaction="exportNdrAwbExcel" name="" value="Download Shipment" id="" class="btn btn-info">&nbsp;&nbsp;&nbsp;&nbsp;
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div>

                                <table class="table table-bordered" cellspacing="0" border="0" id="ctl00_ContentPlaceHolder1_GridView2" style="width:98%;border-collapse:collapse;">
                                    <tbody>
                                        <tr>
                                            <th>SN.</th>
                                            <th>AWB</th>
                                            <th>Order No</th>
                                            <th>Branch</th>
                                            <th>Customer Name</th>
                                            <th>Mobile</th>
                                            <th>Ndr Recevied At</th>
                                            <th>Created At</th>
                                            <th>Updated At</th>
                                        </tr>


                                        <?php $count = 1; ?>
                                        @if (!empty($consignments))
                                        @foreach ($consignments as $consignment)

                                        <tr>
                                            <td style="width:30px;">
                                                {{ $count++ }}
                                            </td>
                                            <td><a href="/ndr/{{$consignment->id}}" target="_blank"><strong>{{ $consignment->awb }}</strong></a></td>
                                            <td>{{ $consignment->order_no }}</td>
                                            <td>{{ $consignment->branch }}</td>
                                            <td>{{ $consignment->customer_name }}</td>
                                            <td>{{ $consignment->mobile }}</td>
                                            <td>{{ $consignment->ndr_recevied_at }}</td>
                                            <td>{{ $consignment->created_at->format('Y-m-d g:i A') }}</td>
                                            <td>{{ $consignment->updated_at->format('Y-m-d g:i A') }}</td>
                                        </tr>

                                        @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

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
        $('#datepicker_from').click(function() {
            $('#datepicker_from').datepicker('show');
        });
        $('#datepicker_to').click(function() {
            $('#datepicker_to').datepicker('show');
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
                    url: 'ajax-search-consignments',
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
    });
</script>

@endsection