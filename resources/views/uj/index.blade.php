@extends('layouts.app')
@section('content')
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/dt/dt-1.11.5/datatables.min.css" />
<style>
    table {
        border-collapse: collapse;
        border-spacing: 0;
        width: 100%;
        border: 1px solid #ddd;
    }

    th,
    td {
        text-align: left;
        padding: 8px;
    }

    tr:nth-child(even) {
        background-color: #f2f2f2
    }

    table.dataTable td.dataTables_empty {
        text-align: left;
        padding-left: 10%;
    }
</style>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="{{asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js')}}"></script>

<div class="container-fluid">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">
            <div class="row">
                <div class="col-md-10 col-md-offset-1">

                    <div class="panel panel-default">
                        <div class="panel-heading">Filter with fields</div>
                        <div class="panel-body">
                            <form method="GET" action="/helloUjwall">

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="date_type_for" class="col-md-5 control-label">Sort By Date:</label>
                                            <div class="col-md-7">
                                                <select id="date_type" name="date_type" class="form-control" autofocus>
                                                    <option value="0" @if(isset($_GET['date_type']) && ($_GET['date_type']==ucfirst('0'))) selected @endif>Updated Date</option>
                                                    <option value="1" @if(isset($_GET['date_type']) && ($_GET['date_type']==ucfirst('1'))) selected @endif>Pickup Date</option>
                                                    <option value="2" @if(isset($_GET['date_type']) && ($_GET['date_type']==ucfirst('2'))) selected @endif>Created Date</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="datepicker_from" class="col-md-5 control-label">From Date:</label>
                                            <div class="col-md-7">
                                                <input class="form-control" type="text" name="date_from" id="datepicker_from" placeholder="yyyy-mm-dd">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="datepicker_to" class="col-md-5 control-label">To Date:</label>
                                            <div class="col-md-7">
                                                <input class="form-control" type="text" name="date_to" id="datepicker_to" placeholder="yyyy-mm-dd">
                                            </div>
                                        </div>
                                    </div>

                                </div>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="to_branch" class="col-md-5 control-label">Sort By Branch:</label>
                                            <div class="col-md-7">
                                                <select id="to_branch" class="form-control" name="branch[]" multiple="multiple" autofocus>
                                                    @foreach($branches as $branch)
                                                    <option value="{{ ucfirst($branch->username) }}" {{!empty(request('branch')) && in_array( ucfirst($branch->username) , request('branch')) ? 'selected' : "" }}>{{ ucfirst($branch->username) }}</option>
                                                    @endforeach
                                                    <option value="TBA" {{!empty(request('branch')) && in_array( 'TBA' , request('branch')) ? 'selected' : "" }}>TBA</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>


                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="customer_name" class="col-md-5 control-label">Sort By Client:</label>
                                            <div class="col-md-7">
                                                <select id="customer_name" multiple="multiple" class="form-control" name="customer_name[]" autofocus>
                                                    @foreach($customers as $customer)
                                                    <option value="{{ $customer->username }}" {{!empty(request('customer_name')) && in_array($customer->username,request('customer_name') ) ? 'selected' : "" }}>{{$customer->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="customer_name" class="col-md-5 control-label">Sort By Status:</label>
                                            <div class="col-md-7">
                                                <select id="current_status" class="form-control" name="current_status[]" multiple="multiple" autofocus>
                                                    <?php $status = \Config::get('constants');
                                                    unset($status['deliveryStatus2'], $status['deliveryStatus4'],  $status['notCollected'], $status['collected'], $status['inScanhubRev'], $status['outScanToClient'], $status['reverseFinalstatus']);
                                                    foreach ($status as $key => $value) {  ?>
                                                        <option value="{{ $value }}" {{ !empty(request('current_status')) && in_array( $value , request('current_status')) ? 'selected' : "" }}>{{$value}}</option>

                                                    <?php } ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <br>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <h5 class="col-md-12 control-label" id="total_items">Total Records Found : <strong>{{$consignments->total()}}</strong> </h5>
                                        </div>
                                    </div>

                                    <div class="col-md-2 col-md-offset-6 text-right">
                                        @if(strtolower(trim(Auth::user()->username))=='master-hub')
                                        <div class="col-md-12" style="margin-top: 5px;">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" value="1" name="extendedReport" id="extendedReport" <?php if (isset($_GET['extendedReport'])) {
                                                                                                                                                        echo 'checked';
                                                                                                                                                    } ?>>
                                                <label class="form-check-label" for="extendedReport">
                                                    Extended Report
                                                </label>
                                            </div>
                                        </div>
                                        @endif
                                    </div>

                                    <div class="col-md-1" style="text-align: end;">
                                        <div class="form-group">
                                            <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
                                        </div>
                                    </div>
                                </div>
                            </form>

                        </div>
                    </div>

                    <div class="panel panel-default">

                        <div class="panel-heading">

                            <div class="row">
                                <div class="col col-xs-6">
                                    <h3 class="panel-title">Consignments</h3>
                                </div>
                                <div class="col col-xs-6 text-right">
                                    <button type="button" class="btn btn-sm btn-primary btn-create" onclick="getFilters()">Export</button>
                                </div>
                            </div>

                        </div>
                        <div class="panel-body">
                            <table id="example" class="table table-hover table-bordered display nowrap" style="width:100%">
                                <thead>
                                    <tr>
                                        <th><em class="fa fa-cog"></em></th>
                                        <th>AWB</th>
                                        <th>Client Name </th>
                                        <th>Payment Type </th>
                                        <th>Amount</th>
                                        <th>Delivery Boy </th>
                                        <th>Last Updated BY </th>
                                        <th>Last Updated AT </th>
                                        <th>Current Status </th>
                                        <th>Branch</th>
                                        <th>Attempts</th>

                                    </tr>
                                </thead>
                                @forelse($consignments as $consignment)
                                <tbody>
                                    <tr>
                                        <td align="center">
                                            <a target="_blank" class="btn btn-default" href="/consignments/{{ $consignment->id }}"><em class="fa fa-eye"></em></a>

                                            @if(Auth::user()->branch === 'Dwarka-Hub' or Auth::user()->branch === 'faraz-hub' or Auth::user()->branch === 'Master-Hub' or Auth::user()->branch === 'Dahisar-Hub' or Auth::user()->branch === 'RT-Nagar-Hub' or Auth::user()->branch === 'Hyderabad-Hub' or Auth::user()->branch === 'Guwahati-Hub' or Auth::user()->branch === 'Patna-Hub' or Auth::user()->branch === 'Kolkata-Hub' or Auth::user()->branch === 'Pune-Hub' or Auth::user()->branch === 'Thane-Hub' or Auth::user()->branch === 'Andheri-Hub' or Auth::user()->branch === 'Kanpur-Hub' or Auth::user()->branch === 'Agra-Hub' or Auth::user()->branch === 'Aligarh-Hub' or Auth::user()->branch === 'Bareilly-Hub' or Auth::user()->branch === 'Mathura-Hub' or Auth::user()->branch === 'Ludhiana-Hub' or Auth::user()->branch === 'Jaipur-Hub' or Auth::user()->branch === 'Dehradun-Hub' or Auth::user()->branch === 'Varanasi-Hub' or Auth::user()->branch === 'Jalandhar-Hub' or Auth::user()->branch === 'Gorakhpur-Hub' or Auth::user()->branch === 'Lucknow-Hub' or Auth::user()->branch === 'Udaipur-Hub' or Auth::user()->branch === 'Ranchi-Hub' or Auth::user()->branch === 'Ahmedabad-Hub')
                                            <?php if ($consignment->is_locked == 1 && $consignment->current_status != \Config::get('constants.deliveryStatus1')) { ?>
                                                <form action="/consignments/unlock/{{ $consignment->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to unlock this consignment for OFD?')">{{ csrf_field() }} <button type="submit" class="btn btn-danger"><em class="fa fa-lock"></em></button></form>
                                            <?php } ?>
                                            @endif
                                            @if(Auth::user()->username === 'faraz-hub')
                                            <form action="/consignments/{{ $consignment->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to delete?')">{{ csrf_field() }} {{ method_field('DELETE') }}<button type="submit" class="btn btn-danger"><em class="fa fa-trash"></em></button></form>
                                            @endif

                                        </td>
                                        <!--<td class="hidden-xs">{{ $consignment->id }}</td>-->

                                        <td>{{ $consignment->awb }}</td>
                                        <td>{{ $consignment->customer_name }}</td>
                                        <td>{{ $consignment->payment_mode }}</td>

                                        <td>
                                            @if(strtoupper($consignment->payment_mode)=="COD")
                                            {{ $consignment->collectable_value }}
                                            @else
                                            {{ 0 }}
                                            @endif
                                        </td>
                                        <td>
                                            @if($consignment->drs)
                                            {{ $consignment->drs->delivery_boy }}
                                            @endif
                                        </td>
                                        <td>{{ $consignment->last_updated_by }}</td>
                                        <td>{{ $consignment->updated_at->format('Y-m-d g:i A') }}</td>
                                        <td>{{ $consignment->current_status }}</td>
                                        <td>{{ $consignment->branch }}</td>
                                        <td>{{ $consignment->no_of_attempts }}</td>
                                    </tr>
                                </tbody>
                                <?php //$i = $i+1; 
                                ?>
                                @empty
                                No Consignments.
                                @endforelse
                            </table>
                        </div>
                        <div class="panel-footer">
                            <div class="row">
                                <div class="col col-xs-4">Page {{ $consignments->currentPage() }} of {{ $consignments->lastPage()  }}
                                </div>
                                <div class="col col-xs-8 pull-right">
                                    <ul class="pagination hidden-xs pull-right">
                                        {{ $consignments->appends(request()->input())->links() }}
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>
    <div id="loader"></div>
</div>

<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>


<!-- <script src="https://code.jquery.com/jquery-3.5.1.js"></script> -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.colVis.min.js"></script>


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




<script>
    function getFilters() {
        var fromDate = document.getElementById("datepicker_from").value;
        var toDate = document.getElementById("datepicker_to").value;

        var date_type = document.getElementById("date_type");

        var dateType = date_type.options[date_type.selectedIndex].text;

        var selectedBranchs = $('#to_branch option:selected').toArray().map(item => item.text).join('|^|');

        var customerName = $('#customer_name option:selected').toArray().map(item => item.value).join('|^|');

        var currentStatus = $('#current_status option:selected').toArray().map(item => item.text).join('|^|');

        cd = (new Date()).toISOString().split('T')[0];

        if (fromDate == '') {
            fromDate = cd;
        } else {
            fromDate = fromDate;
        }
        if (toDate == '') {
            toDate = cd;
        } else {
            toDate = toDate;
        }



        // console.log(fromDate)
        // console.log(toDate)
        console.log(dateType)
        console.log(selectedBranchs)
        console.log(customerName)
        console.log(currentStatus)

        var data = [];

        $(document).ready(function() {
            jQuery('#loader').show();
            jQuery.support.cors = true;
            console.log("Started")
            $.ajax({
                type: 'POST',
                url: '/getdata',
                data: {
                    "date_type": dateType,
                    "from_date": fromDate,
                    "to_date": toDate,
                    "branch": selectedBranchs,
                    "customer_name": customerName,
                    "current_status": currentStatus,

                },
                headers: {
                    'X-CSRF-Token': "{{ csrf_token() }}"
                },
                success: function(response) {
                    data = response;
                    JSONToCSVConvertor(data, "Data", true);
                },
                contentType: "application/x-www-form-urlencoded;charset=utf8",
            });
        });


        function JSONToCSVConvertor(JSONData, ReportTitle, ShowLabel) {
            //If JSONData is not an object then JSON.parse will parse the JSON string in an Object
            var arrData = typeof JSONData != 'object' ? JSON.parse(JSONData) : JSONData;

            var CSV = '';

            //This condition will generate the Label/Header
            if (ShowLabel) {
                var row = "";

                //This loop will extract the label from 1st index of on array
                for (var index in arrData[0]) {

                    //Now convert each value to string and comma-seprated
                    row += index + ',';
                }

                row = row.slice(0, -1);

                //append Label row with line break
                CSV += row + '\r\n';
            }

            //1st loop is to extract each row
            for (var i = 0; i < arrData.length; i++) {
                var row = "";

                //2nd loop will extract each column and convert it in string comma-seprated
                for (var index in arrData[i]) {
                    row += '"' + arrData[i][index] + '",';
                }

                row.slice(0, row.length - 1);

                //add a line break after each row
                CSV += row + '\r\n';
            }

            if (CSV == '') {
                alert("Invalid data");
                return;
            }

            //Generate a file name
            var fileName = "Consignments_";
            //this will remove the blank-spaces from the title and replace it with an underscore
            fileName += ReportTitle.replace(/ /g, "_");

            //Initialize file format you want csv or xls
            var uri = 'data:text/csv;charset=utf-8,' + escape(CSV);

            // Now the little tricky part.
            // you can use either>> window.open(uri);
            // but this will not work in some browsers
            // or you will not get the correct file extension    

            //this trick will generate a temp <a /> tag
            var link = document.createElement("a");
            link.href = uri;

            //set the visibility hidden so it will not effect on your web-layout
            link.style = "visibility:hidden";
            link.download = fileName + ".csv";

            //this part will append the anchor tag and remove it after automatic click
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            jQuery('#loader').hide();
            console.log("Returned")
        }
    }
</script>
@endsection