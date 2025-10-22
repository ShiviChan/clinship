@extends('layouts.app')
@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="{{asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js')}}"></script>
<div class="container-fluid">
   <div class="row" style="margin-top:130px">
      <div class="col-xs-8 col-xs-offset-2">
         <div class="input-group">
            <div class="input-group-btn search-panel">
               <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                  <span id="search_concept">Search: </span></span>
               </button>

            </div>
            <input type="hidden" name="search_param" value="all" id="search_param">
            <input type="text" class="form-control" name="x" id="search_box" placeholder="Enter multiple AWB numbers separated by space.." onkeyup="up()" onkeydown="down()">
            <span class="input-group-btn">
               <button class="btn btn-default" type="button"><i class="fa fa-search" aria-hidden="true"></i>
               </button>
            </span>
         </div>
      </div>
   </div>
   <div class="row">
      <div class="col-xs-8 col-xs-offset-4">
         <img id="loading" src="{{URL::asset('/image/loading-dash.gif')}}" style="display:none" alt="Loading..." height="200" width="250">
      </div>
   </div>
   <div class="row" id="search-results">
      <div>
         <p>
         <div class="row">
            <form method="GET" action="/consignments">

                  <div class="col-md-4">
                     <div class="form-group">
                        <label for="date_type_for" class="col-md-5 control-label">Sort By Date:</label>
                        <div class="col-md-7">
                           <select id="date_type" name="date_type" class="form-control" autofocus>
                              <option value="0" @if(isset($_GET['date_type']) && ($_GET['date_type']==ucfirst('0'))) selected @endif>Updated Date</option>
                              <option value="1" @if(isset($_GET['date_type']) && ($_GET['date_type']==ucfirst('1'))) selected @endif>Pickup Date</option>
                           </select>
                        </div>
                     </div>
                  </div>

                  <div class="col-md-4">
                     <fieldset>
                        <div class="control-group">
                            <div class="controls">
                                <label for="date_from" class="col-md-5 control-label">From Date:</label>
                                <div class="col-md-7 xdisplay_inputx form-group has-feedback">
                                    <input type="text" name="date_from"
                                        class="form-control has-feedback-left" id="single_cal1"
                                        placeholder="First Name" aria-describedby="inputSuccess2Status">
                                    <span class="fa fa-calendar-o form-control-feedback left"
                                        aria-hidden="true"></span>
                                    <span id="inputSuccess2Status" class="sr-only">(success)</span>
                                </div>
                            </div>
                        </div>
                    </fieldset>
                  </div>

                  <div class="col-md-4">
                     <fieldset>
                        <div class="control-group">
                            <div class="controls">
                                <label for="date_to" class="col-md-5 control-label">To Date:</label>
                                <div class="col-md-7 xdisplay_inputx form-group has-feedback">
                                    <input type="text" name="date_to" class="form-control has-feedback-left"
                                        id="single_cal3" placeholder="First Name"
                                        aria-describedby="inputSuccess2Status3">
                                    <span class="fa fa-calendar-o form-control-feedback left"
                                        aria-hidden="true"></span>
                                    <span id="inputSuccess2Status3" class="sr-only">(success)</span>
                                </div>
                            </div>
                        </div>
                    </fieldset>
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
                        <h5 class="col-md-12 control-label">Total Records Found : <strong>{{ $consignments->total() }}</strong> </h5>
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
         </p>
         <br />
         <div class="panel panel-default panel-table">
            <div class="panel-heading">
               <div class="row">
                  <div class="col col-xs-6">
                     <h3 class="panel-title">Consignments</h3>
                  </div>
                  <div class="col col-xs-6 text-right">
                     <a href="/consignments/create"><button type="button" class="btn btn-sm btn-primary btn-create">Add New</button></a>
                     <a href="/consignments/exportExcel?date_from=<?php if (isset($_GET['date_from'])) {
                                                                     echo  $_GET['date_from'];
                                                                  } ?>&date_to=<?php if (isset($_GET['date_to'])) {
                                                                                    echo  $_GET['date_to'];
                                                                                 } ?>&date_type=<?php if (isset($_GET['date_type'])) {
                                                                                                   echo  $_GET['date_type'];
                                                                                                } ?>&branch={{ app('request')->input('branch') ? implode(',' , app('request')->input('branch')) : '' }}&customer_name={{ app('request')->input('customer_name')? implode(',', app('request')->input('customer_name')):'' }}&current_status={{app('request')->input('current_status') ? implode(',' , app('request')->input('current_status')) : '' }}&extendedReport=<?php if (isset($_GET['extendedReport'])) {
                                                                                                                                                                                                                                                                                                                                                                                                                                                                        echo  $_GET['extendedReport'];
                                                                                                                                                                                                                                                                                                                                                                                                                                                                     } ?>"><button type="button" class="btn btn-sm btn-primary btn-create">Export</button></a>
                  </div>
               </div>
            </div>
            <div class="panel-body">
               <table class="table table-striped table-bordered table-list">
                  <thead>
                     <tr>
                        <th><em class="fa fa-cog"></em></th>
                        <!--<th class="hidden-xs">ID</th>-->
                        <th>Data Received Date</th>
                        <th>AWB</th>
                        <th>Client Name</th>
                        <th>Payment Type</th>
                        <th>Amount</th>
                        <th>Delivery Boy</th>
                        <th>Pincode</th>
                        <th>Last Updated BY</th>
                        <th>Last Updated AT</th>
                        <th>Current Status</th>
                        <th>Branch</th>
                        <th>Attempts</th>
                     </tr>
                  </thead>
                  <!--<?php $action = false;
                        $rto_count = 0; //$i=0;
                        ?>-->
                  @forelse($consignments as $consignment)
                  <!--
                  <?php if (empty($consignment->rto_reason)) $action = true;
                  else {
                     $rto_count = $rto_count + 1;
                  } ?>
                  -->
                  <tbody>
                     <tr>
                        <td align="center">
                           <a target="_blank" class="btn btn-default" href="/consignments/{{ $consignment->id }}"><em class="fa fa-eye"></em></a>
                           <!-- @if(Auth::user()->username === 'Master-Hub')                                  
                        <a class="btn btn-default" href="/consignments/{{ $consignment->id }}/edit" ><em class="fa fa-pencil"></em></a>
                        @endif -->
                           @if(Auth::user()->branch === 'Dwarka-Hub' or Auth::user()->branch === 'faraz-hub' or Auth::user()->branch === 'Master-Hub' or Auth::user()->branch === 'Dahisar-Hub' or Auth::user()->branch === 'RT-Nagar-Hub' or Auth::user()->branch === 'Hyderabad-Hub' or Auth::user()->branch === 'Guwahati-Hub' or Auth::user()->branch === 'Patna-Hub' or Auth::user()->branch === 'Kolkata-Hub' or Auth::user()->branch === 'Pune-Hub' or Auth::user()->branch === 'Thane-Hub' or Auth::user()->branch === 'Andheri-Hub' or Auth::user()->branch === 'Kanpur-Hub' or Auth::user()->branch === 'Agra-Hub' or Auth::user()->branch === 'Aligarh-Hub' or Auth::user()->branch === 'Bareilly-Hub' or Auth::user()->branch === 'Mathura-Hub' or Auth::user()->branch === 'Ludhiana-Hub' or Auth::user()->branch === 'Jaipur-Hub' or Auth::user()->branch === 'Dehradun-Hub' or Auth::user()->branch === 'Varanasi-Hub' or Auth::user()->branch === 'Jalandhar-Hub' or Auth::user()->branch === 'Gorakhpur-Hub' or Auth::user()->branch === 'Lucknow-Hub' or Auth::user()->branch === 'Udaipur-Hub' or Auth::user()->branch === 'Ranchi-Hub' or Auth::user()->branch === 'Ahmedabad-Hub' or Auth::user()->branch === 'Allahabad-Hub' or Auth::user()->branch === 'LKO-Aliganj-Hub')
                           <?php if ($consignment->is_locked == 1 && $consignment->current_status != \Config::get('constants.deliveryStatus1')) { ?>
                              <form action="/consignments/unlock/{{ $consignment->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to unlock this consignment for OFD?')">{{ csrf_field() }} <button type="submit" class="btn btn-danger"><em class="fa fa-lock"></em></button></form>
                           <?php } ?>
                           @endif
                           @if(Auth::user()->username === 'faraz-hub')
                           <form action="/consignments/{{ $consignment->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to delete?')">{{ csrf_field() }} {{ method_field('DELETE') }}<button type="submit" class="btn btn-danger"><em class="fa fa-trash"></em></button></form>
                           @endif

                        </td>
                        <!--<td class="hidden-xs">{{ $consignment->id }}</td>-->
                        <td>{{ $consignment->created_at->format('Y-m-d g:i A') }}</td>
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
                        <td>{{ $consignment->pincode }}</td>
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
               <!--<?php echo "RTO Found : " . $rto_count; ?>-->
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
<!--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>-->
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
   $(function() {
            $("#single_cal1").daterangepicker({
                singleDatePicker: true,
                showDropdowns: true,
                startDate: new Date(),
                minYear: 1901,
                maxYear: parseInt(moment().format('YYYY'), 10),
                locale: {
                    format: 'YYYY-MM-DD'
                }
            });

            $("#single_cal3").daterangepicker({
                singleDatePicker: true,
                showDropdowns: true,
                startDate: new Date(),
                minYear: 1901,
                maxYear: parseInt(moment().format('YYYY'), 10),
                locale: {
                    format: 'YYYY-MM-DD'
                }
            });
        });

</script>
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