@extends('layouts.app')
@section('content')
<div class="container-fluid">

<div class="row"  id="search-results">
   <div class="col-md-10 col-md-offset-1">
      <h4></h4>
      <p>
      <div class="row">  
      <form method="GET" >

<div class="row">
        <div class="col-md-4" style="margin-bottom:10px">

         <div class="form-group">
            <label for="datepicker_from" class="col-md-4 control-label">From Date:</label>
            <div class="col-md-8">
               <input autocomplete="off" class="form-control" type="text" name="date_from" id="datepicker_from" placeholder="yyyy-mm-dd" value="<?php echo (!empty($date_from) ? $date_from : '') ?>">
            </div>
         </div>
        </div>
        
        <div class="col-md-4" style="margin-bottom:10px"> 
         <div class="form-group">
            <label for="datepicker_to" class="col-md-3 control-label">To Date:</label>
            <div class="col-md-9">
               <input autocomplete="off" class="form-control" type="text" name="date_to" id="datepicker_to" placeholder="yyyy-mm-dd" value="<?php echo (!empty($date_to) ? $date_to : '') ?>">
            </div>
         </div>
        </div>
		
        <div class="col-md-4" style="margin-bottom:10px">
         <div class="form-group">
		 <?php
		   
		 ?>
            <label for="to_branch" class="col-md-5 control-label">Sort By Branch:</label>
            <div class="col-md-7">
               <select id="to_branch" class="form-control" name="branch"   autofocus>
                  <!-- <option value="">None</option> -->
				  <option value="all" selected>All</option>
                  @foreach($branches as $branch)
                  <option value="{{ ucfirst($branch->username) }}" @if(isset($_GET['branch']) &&  ($_GET['branch'] == ucfirst($branch->username))) selected  @endif>{{ ucfirst($branch->username) }}</option>
                  @endforeach
               </select>
            </div>
         </div>
        </div>
		
		
		<!-- <div class="col-md-4">
         
         <div class="form-group">
		 <?php
		   
		 ?>
            <!-- <label for="to_branch" class="col-md-6 control-label">Sort By Client:</label>
            <div class="col-md-6">
               <select id="to_branch" class="form-control" name="client_name"   autofocus>
                  <option value="">None</option>
                  @foreach($customers as $customer)
                  <option value="{{ ucfirst($customer->customer_name) }}" @if(isset($_GET['client_name']) &&  ($_GET['client_name'] == ucfirst($customer->customer_name))) selected  @endif>{{ ucfirst($customer->customer_name) }}</option>
                  @endforeach
               </select>
            </div 
         </div>
        </div> -->

</div>


        
         
        <div class="col-md-4" style="margin-bottom:10px">
         <div class="form-group">
          <div class="col-md-4">
           <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
          </div>
         </div>
        </div>
		
</div>

      </form>
      </div>      
      </p>
      <br />
      <div class="panel panel-default panel-table col-md-12">
         <div class="panel-heading">
            <div class="row">
               <div class="col-md-12">
                  <h3 class="panel-title">Consignments</h3>
				  
				  <span>
				    <?php
					 if(empty($_GET['client_name']))
					 {
					 if(!empty($shipment_recieved))
					  {
						foreach($shipment_recieved as $row)
						{
							echo "Shipment Recieved - ". $row->shipment_recieved;
							$sr = $row->shipment_recieved;
						}						
					  }
					  else
					  {
						  ?>
						    shipment Recieved - 0
						  <?php
					  }
					 }
					?>
				  </span>
				   
				    &nbsp;&nbsp;&nbsp;&nbsp;
				  
				  <span>
				    <?php
					if(empty($_GET['client_name']))
					{
					  if(!empty($ofd))
					  {
						foreach($ofd as $row)
						{
							echo "OFD - ". $row->ofd;
							$of = $row->ofd;
						}						
					  }
					  else
					  {
						  ?>
						    OFD - 0
						  <?php
					  }
					}
					?>
				  </span>
				  
				  
				  
				  
				  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
				  <?php
				  
				  $shipments_not_closed_count = 0;
					 $delivered_count = 0;
					 $undelivered_count = 0;
					 $other_count = 0;
				  ?>
				  
				  <span id="shipments_not_closed_count">
				     Counts Preparing <img src='public/image/report_loading.gif' style="width:30px; height:25px"/>   
				  </span>
				  
				  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
				  
				  <span id="delivered_count">
				     
				  </span>
				  
				  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
				  
				  <span id="undelivered_count">
				     
				  </span>
				  
				  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
				  
				  <span id="other_count">
				     
				  </span>
				  
				 <!--  <span>
				    <?php
					  if(!empty($last_status))
					  {
						echo 'Updated - '.count($last_status);						
					  }
					  else
					  {
						  ?>
						    OFD - 0
						  <?php
					  }
					?>
				  </span> -->
				   <div style="float:right">
			  <?php
			  
			    if(empty($_GET['client_name']))
				{
					if(!empty($date_from) && !empty($date_to) && !empty($mybranch))
					{
						?>
						  <a href="<?php echo 'new_consignments/exportxls?date_from='.$date_from.'&date_to='.$date_to.'&branch='.$mybranch ?>">Export</a>
						<?php
					}
					 else if(empty($date_from) && empty($date_to) && !empty($mybranch))
					{
						?>
						  <a href="<?php echo 'new_consignments/exportxls?branch='.$mybranch ?>">Export</a>
						<?php
					}
					else if(empty($date_from) && empty($date_to) && empty($mybranch))
					{
						?>
						  <a href="<?php echo 'new_consignments/exportxls' ?>">Export</a>
						<?php
					}
				}
				else
				{
					if(!empty($date_from) && !empty($date_to) && !empty($mybranch))
					{
						?>
						  <a href="<?php echo 'new_consignments/exportxls?date_from='.$date_from.'&date_to='.$date_to.'&branch='.$mybranch.'&client_name='.$_GET['client_name'] ?>">Export</a>
						<?php
					}
					 else if(empty($date_from) && empty($date_to) && !empty($mybranch))
					{
						?>
						  <a href="<?php echo 'new_consignments/exportxls?branch='.$mybranch.'&client_name='.$_GET['client_name'] ?>">Export</a>
						<?php
					}
					else if(empty($date_from) && empty($date_to) && empty($mybranch))
					{
						?>
						  <a href="<?php echo 'new_consignments/exportxls'.'&client_name='.$_GET['client_name'] ?>">Export</a>
						<?php
					}
				}
				
			    
			  ?>
			</div>
               </div>
               
            </div>
         </div>
		 
		 <?php $rider_table_string = ""; ?>
		 
         <div class="panel-body col-md-12">
		    
			<div id="rider_links">
				
			</div>
			<div id="rider_report">
            </div>			
				
             <style>
			    th
				{
					padding:1px;
				}
				td
				{
					padding:2px;
				}
             </style>			 
				
            <table style="font-size:0.8em; color:black" class="table table-striped table-bordered table-list col-md-12">
               <thead>
                  <tr>
                     <!-- <th><em class="fa fa-cog"></em></th>-->
                     <!--<th class="hidden-xs">ID</th>-->
					 
					 <th>S. No</th>
					 <?php
					 if(empty($_GET['client_name']))
					 {
						?>
						<!-- <th>Shipment Recieved</th> -->
						<?php
					 }
					 ?>
					 <!-- <th>OFD</th> -->
                     <th>Branch</th>
					 <th>AWB</th>
					 <th style="width:5%" >Customer Name</th>
                     <th>DRS Code</th>
                     <th style="width:5%">Delivery Boy</th>
					 <th>Mobile</th>
                     
                     <th>Day End Status </th>
					 <th>Remarks</th>
					 <th>Consignee Name</th>
					 <th>Consignee Address</th>
					 <th>Payment mode</th>
                     <th>Collectable Value</th>
					 <th>Created At</th>
					 <th>Updated At</th>
					 <th>Updated By Platform</th>
					 
                  </tr>
               </thead>
               <!--<?php $action = false; $rto_count = 0; //$i=0;?>-->
			
                <?php if(!empty($last_status))
				{
					 $i = 0;
					 $current_drs = '';
					 $before_drs = '';
					 
					 $first_row = 0;
					 $prev_mobile_flag = "";
					 $rider_ofd_count = 0;
					 $rider_delivered_count = 0;
					 $rider_undelivered_count = 0;
					 $rider_not_attempted_count = 0;
					 $rider_table2_name = "";
					 $rider_table2_phone = "";
					 $rider_table2_branch = "";
					 
					 $rider_table_string = $rider_table_string . "<table border='1' id='rider_table' style='font-size:0.8em; color:black; display:none'>".
                                                    "<th>Branch</th>".
													"<th>Rider Name</th>".
													"<th>Phone number</th>".
													"<th>OFD</th>".
													"<th>Not Closed</th>".
													"<th>Delivered</th>".
													"<th>Undelivered</th>";
												  
						$record_exists = 0;
					?>
					@foreach($last_status as $row)
					<?php if(!empty($drs_array[$row->drs_code]))
					      {
					?>
                    <tr>
					
					 <td><?php echo $i++; $record_exists = 1; ?></td>
					 
					 <?php
					   if(empty($_GET['client_name']))
					   {
					   ?>
					    <!--  <td>
						 <?php
						   if($i == 1)
						   {
							  if(!empty($sr))
							  {
							     echo $sr;						
							  }
							  else
							  {
								  
									 
								
						      }
						   }
						   else
						   {
						     echo '-';
						   }
						 ?>
						 </td> -->
					   <?php
					   }  
				     ?>
					
					
					 
					 <!-- <td id="client_ofd">
					   <?php
					     if($i == 1)
						 {
							  if(!empty($of))
							  {
							
									echo $of;
												
							  }
							  else
							  {
								  ?>
									 0
								  <?php
							  } 
						 }
						 else
						 {
						   echo '-';
						 }
					   ?>
					 </td> -->
				     <td> <?php  echo(!empty($row->location) ? $row->location : '-') ?>  </td>
                     <td> <?php echo (!empty($row->awb) ? $row->awb : '-') ?>  </td>
					 <td> <?php echo (!empty($row->customer_name) ? $row->customer_name : '-') ?>  </td>
					 <td> 
					   <?php 
					      echo (!empty($row->drs_code) ? $row->drs_code : '-') ;
						?>  
					 </td>
					 <td style="width:5%; padding:2px; padding-right:0px"> 
					    <?php echo (!empty($drs_array[$row->drs_code]) ? $drs_array[$row->drs_code]['delivery_boy'] : '-') ?>  </td>
					 <td> 
					    <?php 
						
						    $rider_table_string = $rider_table_string . "<tr>";
						
						    echo (!empty($drs_array[$row->drs_code]) ? $drs_array[$row->drs_code]['mobile'] : '-') ;
							if($first_row == 0)
							{
							   $prev_mobile_flag = 	$drs_array[$row->drs_code]['mobile'];
							   $rider_ofd_count++;
							   if($row->current_status == 'Out for Delivery')
							   {
								   $rider_not_attempted_count++;
							   }
							   else if($row->current_status == 'Delivered')
							   {
								  $rider_delivered_count++; 
							   }
							   else if(trim($row->current_status) == 'Undelivered' || trim($row->current_status) == 'Process to be RTO' || trim($row->current_status) == 'RTO Initiated' ||  trim($row->current_status == 'RTO - Pending To Transit') || trim($row->current_status) == 'RTO - Transit to HUB' || trim($row->current_status) == 'RTO - Received By HUB' || trim($row->current_status) == 'RTO OFD' || trim($row->current_status) == 'Scheduled-RTO')
							   {
								  $rider_undelivered_count++;
							   }
							   $rider_table2_name = $drs_array[$row->drs_code]['delivery_boy'];
							   $rider_table2_phone = $drs_array[$row->drs_code]['mobile'];
							   $rider_table2_branch = $row->location;
							   
							   $first_row++;
							}
                            else
							{
							  if($prev_mobile_flag == $drs_array[$row->drs_code]['mobile'])
							  {
								$rider_ofd_count++;
							    if($row->current_status == 'Out for Delivery')
							    {
								   $rider_not_attempted_count++;
							    }
							    else if($row->current_status == 'Delivered')
							    {
								  $rider_delivered_count++; 
							    }
							    else if(trim($row->current_status) == 'Undelivered' || trim($row->current_status) == 'Process to be RTO' || trim($row->current_status) == 'RTO Initiated' ||  trim($row->current_status == 'RTO - Pending To Transit') || trim($row->current_status) == 'RTO - Transit to HUB' || trim($row->current_status) == 'RTO - Received By HUB' || trim($row->current_status) == 'RTO OFD' || trim($row->current_status) == 'Scheduled-RTO')
							    {
								  $rider_undelivered_count++;
							    }
							    $rider_table2_name = $drs_array[$row->drs_code]['delivery_boy'];
							    $rider_table2_phone = $drs_array[$row->drs_code]['mobile'];
							    $rider_table2_branch = $row->location;   
							  }
							  else
							  {
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_table2_branch;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_table2_name;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_table2_phone;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_ofd_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_not_attempted_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_delivered_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_undelivered_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "</tr>"; 
								
								
								$rider_ofd_count = 0;
								$rider_delivered_count = 0;
								$rider_undelivered_count = 0;
								$rider_not_attempted_count = 0;
								
								$rider_ofd_count++;
								
								
								 if($row->current_status == 'Out for Delivery')
							    {
								   $rider_not_attempted_count++;
							    }
							    else if($row->current_status == 'Delivered')
							    {
								  $rider_delivered_count++; 
							    }
							    else if(trim($row->current_status) == 'Undelivered' || trim($row->current_status) == 'Process to be RTO' || trim($row->current_status) == 'RTO Initiated' ||  trim($row->current_status == 'RTO - Pending To Transit') || trim($row->current_status) == 'RTO - Transit to HUB' || trim($row->current_status) == 'RTO - Received By HUB' || trim($row->current_status) == 'RTO OFD' || trim($row->current_status) == 'Scheduled-RTO')
							    {
								  $rider_undelivered_count++;
							    }
								
								$rider_table2_name = $drs_array[$row->drs_code]['delivery_boy'];
							    $rider_table2_phone = $drs_array[$row->drs_code]['mobile'];
							    $rider_table2_branch = $row->location;   
								
                              }
							  $prev_mobile_flag = $drs_array[$row->drs_code]['mobile'];
							}								
                        ?> 
					 </td>
						
					 <td <?php if(trim($row->current_status) == 'Out for Delivery') echo "style='background-color:red'" ?>>
                         <?php 
						      if(!empty($row->current_status) && trim($row->current_status) == 'Out for Delivery')
							  {
								  $shipments_not_closed_count++;
							  }
							  else if(trim($row->current_status) == 'Delivered')
							  {
								 $delivered_count++;
							  }
							  else if(trim($row->current_status) == 'Undelivered' || trim($row->current_status) == 'Process to be RTO' || trim($row->current_status) == 'RTO Initiated' ||  trim($row->current_status == 'RTO - Pending To Transit') || trim($row->current_status) == 'RTO - Transit to HUB' || trim($row->current_status) == 'RTO - Received By HUB' || trim($row->current_status) == 'RTO OFD' || trim($row->current_status) == 'Scheduled-RTO')
							  {
								$undelivered_count++;  
							  }
							  else
							  {
								  $other_count = $row->current_status;
							  }
							  
							  if($row->current_status == 'Process to be RTO' || $row->current_status == 'RTO Initiated' || $row->current_status == 'RTO - Pending To Transit'
						         || $row->current_status == 'RTO - Transit to HUB' || $row->current_status == 'RTO OFD' || $row->current_status == 'RTO Delivered'
							     || $row->current_status == 'Scheduled-RTO')
							  {
								  $row->current_status = 'Undelivered';
							  }
						      echo (!empty($row->current_status) ? $row->current_status : '-') 
						   ?>  
                     </td>
					 
					 <td> <?php echo (!empty($row->remarks) ? $row->remarks : '-') ?>  </td>
					 
					 <td> <?php echo (!empty($row->consignee) ? $row->consignee : '-') ?>  </td>
					 <td> <?php echo (!empty($row->consignee_address) ? $row->consignee_address : '-') ?>  </td>
					 <td> <?php echo (!empty($row->payment_mode) ? $row->payment_mode : '-') ?>  </td>
					 <td> <?php echo (!empty($row->collectable_value) ? $row->collectable_value : '-') ?>  </td>
					 <td> <?php echo (!empty($row->created_at) ? $row->created_at : '-') ?>  </td>
					 <td> <?php echo (!empty($row->updated_at) ? $row->updated_at : '-') ?>  </td>
					 <td> <?php echo (!empty($row->updated_by_platform) ? $row->updated_by_platform : 'web') ?>  </td>
					 
					 
					 
                   </tr>
                   <?php
					      }
                   ?>
				  @endforeach 
				  <?php
				}
				if(!empty($record_exists) && $record_exists == 1)
				{
				   	$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_table2_branch;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_table2_name;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_table2_phone;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_ofd_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_not_attempted_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_delivered_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "<td>";
								$rider_table_string = $rider_table_string . $rider_undelivered_count;
								$rider_table_string = $rider_table_string . "</td>";
								
								$rider_table_string = $rider_table_string . "</tr>"; 
				}
				
				$rider_table_string = $rider_table_string . "</table>";
				
				
				  ?>
               </tbody>
               
            </table>
            <!--<?php echo "RTO Found : " . $rto_count; ?>-->
         </div>
         <div class="panel-footer">
            <div class="row">
               <div class="col col-xs-4 col-md-12">
               </div>
               <div class="col col-xs-8 pull-right col-md-12">
                  <ul class="pagination hidden-xs pull-right">
                     
                  </ul>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
   $.noConflict();  //Not to conflict with other scripts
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
   
   if(getUrlParameter('date_from')){
   var date_from = getUrlParameter('date_from');
   
   }else{
   var date_from = new Date();
   }
   
   if(getUrlParameter('date_to')){
   var date_to = getUrlParameter('date_to');
   
   }else{
   var date_to = new Date();
   }
   
   
       $( "#datepicker_from" ).datepicker({
           changeMonth: true,
           changeYear: true,
           dateFormat : 'yy-mm-dd',
           defaultDate: new Date(),
       }).datepicker("setDate", date_from);
   
       $( "#datepicker_to" ).datepicker({
           changeMonth: true,
           changeYear: true,
           dateFormat : 'yy-mm-dd',
           defaultDate: new Date(),
       }).datepicker("setDate", date_to);
   
   
     } );
	 
	 
	 
     
	 
	 function show_rider_table(e, element)
     {
	   //document.getElementById('rider_report').appendChild("<?php echo $rider_table_string ?>");
	   document.getElementById('rider_report').innerHTML = "<?php echo $rider_table_string; ?>"
	   document.getElementById('rider_table_note').innerHTML = "<span style='font-size:0.8em; color:blue'><b>NOTE:-</b> If blank rows occured in exported excel file then to remove blank rows follow these steps : -  <br>1. Open downloaded excel file. <br>2. If 'Enable Editing' button is displayed then click on it otherwise go to step 3 <br>3. Press F5 <br>4. Click on 'special'<br>5. Choose 'blank' then click on 'OK' button.<br>6. Now click mouse right button on grey colored rows. <br>7.Click on Delete. <br>8. choose 'entire rows' then click ok.</span>";
		
		
	   //document.getElementById('rider_table').style.display = "block";
	   $('#rider_table').show(1000);
     }
	 
	 function hide_rider_table(e, element)
     {
	    $('#rider_table').hide(1000);
		document.getElementById('rider_table_note').innerHTML = "";
     }
	 
	 
	 
	 
	function exportTableToExcel(filename = '')
	{
		var downloadLink;
		var dataType = 'application/vnd.ms-excel';
		var tableSelect = document.getElementById('rider_table');
		var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');

		// Specify file name
		filename = filename?filename+'.xls':'excel_data.xls';

		// Create download link element
		downloadLink = document.createElement("a");

		document.body.appendChild(downloadLink);

		if(navigator.msSaveOrOpenBlob){
			var blob = new Blob(['\ufeff', tableHTML], {
				type: dataType
			});
			navigator.msSaveOrOpenBlob( blob, filename);
		}else{
			// Create a link to the file
			downloadLink.href = 'data:' + dataType + ', ' + tableHTML;

			// Setting the file name
			downloadLink.download = filename;
			
			//triggering the function
			downloadLink.click();
		}
    }
	 
	 
</script>

<script>
   jQuery(document).ready(function(e){
       $('.search-panel .dropdown-menu').find('a').click(function(e) {
       e.preventDefault();
       var param = $(this).attr("href").replace("#","");
       if(param){
         $('#search_box').attr('disabled', false); 
         $('#search_box').attr('placeholder', $(this).attr("data")); 
       }
       var concept = $(this).text();
       $('.search-panel span#search_concept').text(concept);
       $('.input-group #search_param').val(param);
     });
   }
   
  );
  
  
   
   
   var timer;
   function up() {
       timer = setTimeout(function() { 
           var keywords = $('#search_box').val(); 
           var param = $('#search_param').val(); 
           if (keywords.length > 0) { 
             $("#loading").show();
             $.ajax({
                 url: 'ajax-search-consignments',
                 method: 'GET',
                 data:{keywords: keywords, param : param}
             }).done(function(response){
                 $("#loading").hide();
                 $('#search-results').html(response);          
             });
           }
       }, 500);
   }
   
   function down() {
       clearTimeout(timer);
   }
   
   
   <?php
     if(!empty($_GET['client_name']))
	 {
		 ?>
		document.getElementById('client_ofd').innerHTML = <?php echo $i; ?>; 
		<?php
	 }
   ?>
   
   document.getElementById('shipments_not_closed_count').innerHTML = '<?php echo "Shipments not closed - ". $shipments_not_closed_count; ?>';
   
   document.getElementById('delivered_count').innerHTML = '<?php echo "Delivered - ". $delivered_count; ?>';
   
   document.getElementById('undelivered_count').innerHTML = '<?php echo "Undelivered - ". $undelivered_count; ?>';
  
   document.getElementById('rider_links').innerHTML = "<a onclick='show_rider_table(event, this)'>View Rider Report</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"+
				                                      "<a onclick='hide_rider_table(event, this)'>Hide Rider Report</a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"+
				                                      "<a onclick='exportTableToExcel()'>Export Rider Report</a>"+ "&nbsp;&nbsp;&nbsp;"+
													  "<span id='rider_table_note'></span>";
  
   
  /* $(function(){
    $('#export_rider_report').click(function(){
        var url='data:application/vnd.ms-excel,' + encodeURIComponent($('#tableWrap').html());
        location.href=url;
        return false;
    })
});*/
   
   
</script>
@endsection