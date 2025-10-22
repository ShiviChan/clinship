@extends('layouts.app')
@section('content')
<div class="container-fluid">

<div class="row"  id="search-results">
   <div class="col-md-10 col-md-offset-1">
    
      <div class="row">  
      <form method="GET" >

<div class="row">
        <div class="col-md-4" style="margin-top:10px;">

         <div class="form-group">
            <label for="datepicker_from" class="col-md-5 control-label">From Date:</label>
            <div class="col-md-7">
               <input autocomplete="off" class="form-control" type="text" name="date_from" id="datepicker_from" placeholder="yyyy-mm-dd" value="<?php echo (!empty($date_from) ? $date_from : '') ?>">
            </div>
         </div>
        </div>
        
        <div class="col-md-4" style="margin-top:10px;"> 
         <div class="form-group">
            <label for="datepicker_to" class="col-md-5 control-label">To Date:</label>
            <div class="col-md-7">
               <input autocomplete="off" class="form-control" type="text" name="date_to" id="datepicker_to" placeholder="yyyy-mm-dd" value="<?php echo (!empty($date_to) ? $date_to : '') ?>">
            </div>
         </div>
        </div>
		
        
		
		


        <div class="col-md-4" style="margin-top:10px"> 
         <div class="form-group">
		   <label for="to_branch" class="col-md-5 control-label">Branch:</label>
            <div class="col-md-7">
               <select id="to_branch" class="form-control" name="branch"   autofocus>
                  <option value="" selected>Select Branch</option>
				  <?php
				    if(!empty($branches))
				    {
				  ?>
                  @foreach($branches as $branch)
                  <option value="{{ ucfirst($branch->username) }}" @if(isset($_GET['branch']) &&  ($_GET['branch'] == ucfirst($branch->username))) selected  @endif>{{ ucfirst($branch->username) }}</option>
                  @endforeach
				  <?php
				    }
					else
					{
						?>
						  <option value="">Branches not Found</option>
						<?php
					}
				  ?>
               </select>
            </div>
         </div>
        </div>


         <div class="col-md-4" style="margin-top:10px"> 
         <div class="form-group">
		   <label for="to_branch" class="col-md-5 control-label">Order By:</label>
            <div class="col-md-7">
               <select id="to_branch" class="form-control" name="order_by"   autofocus>
                  <option value="" selected>Select order type</option>
				  <option value="drs.delivery_boy" <?php echo (!empty($order_by) && $order_by == 'drs.delivery_boy' ? 'selected' : '') ?> >Rider Name</option>
				  <option value="consignments.branch" <?php echo (!empty($order_by) && $order_by == 'consignments.branch' ? 'selected' : '') ?> >Branch Name</option>
				
               </select>
            </div>
         </div>
        </div>

		 <div class="col-md-4" style="margin-top:10px;">
         
        <div class="form-group">
          <div class="col-md-4">
           <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
          </div>
         </div>
      
        </div>

      </form>
      </div>      
      </p>
	  
	  <br> 
	  <div style='margin-left:3%'>
	     <!-- Shipments Recieved : -->
		 <?php
		   /*if(!empty($total_receieved_count))
			    echo $total_receieved_count;
		   else
			   echo '-';
		 */?>
		 OFD : 
		 <?php
		   if(!empty($total_ofd_count))
			   echo $total_ofd_count;
		   else
			   echo '-';
		 ?>
		 
		 &nbsp;&nbsp;&nbsp; OFD Not Closed: 
		 <?php
		   if(!empty($ofd_not_closed))
		   {
			  $ofd_not_closed_count = 0;
			  foreach($ofd_not_closed as $row)
			  {
                $ofd_not_closed_count = $ofd_not_closed_count + $row->ofd_not_closed;				  
			  }	
			  if($ofd_not_closed_count > 0)
			  {
				 /*if(!empty($branchy))
				   $src = 'shipments_tat_over?shipment_status=Out for Delivery&branch='.$branchy;
			     else
				   $src = 'shipments_tat_over?shipment_status=Out for Delivery&branch=';
			       
				   echo "<a target='_blank' href='$src'>$ofd_not_closed_count</a>";*/
				   echo $ofd_not_closed_count;	
			  }
			  else
                echo $ofd_not_closed_count;			  
		   }     
		   else
			   echo 'N/A';
		 ?>
		 
	    <!--  &nbsp;&nbsp;&nbsp; Shipment Received Not Closed: -->
		 <?php
		  /* if(!empty($shipments_recieved_not_closed))
		   {
			  $shipments_recieved_not_closed_count = 0;
			  foreach($shipments_recieved_not_closed as $row)
			  {
                $shipments_recieved_not_closed_count = $shipments_recieved_not_closed_count + $row->recieved_not_closed;				  
			  }	
			  echo $shipments_recieved_not_closed_count;			  
		   }     
		   else
			   echo 'N/A';
		 */?>
		 
		 <!-- <span style="display:none" id="download_wait">File is Downloading... <img src='public/image/report_loading.gif' style="width:30px; height:25px"/> </span> -->
		 
	  </div>
	  
	    <?php
	    $src = "rider_report/export?";
		$src2 = "rider_report/detailed_export?";
	    if(!empty($date_from) && !empty($date_to))
		{
			$src = $src . 'date_from='. $date_from.'&';
			$src = $src . 'date_to=' . $date_to.'&';
			$src2 = $src2 . 'date_from='. $date_from.'&';
			$src2 = $src2 . 'date_to=' . $date_to.'&';
		}
		if(!empty($branchy))
		{
			$src = $src . 'branch='.$branchy.'&'; 
			$src2 = $src2 . 'branch='.$branchy.'&'; 
		}
		if(!empty($order_by))
		{
			$src = $src . 'order_by='.$order_by.'&';
			$src2 = $src2 . 'order_by='.$order_by.'&';
		}
	  ?>
	  <div style="float:right"><a href='<?php echo $src ?>'>Export</a> | <a onclick="download_wait()" href='<?php echo $src2 ?>'>Detailed Export</a></div>
	  <div style="clear:float"></div>
	  <br>
	  
      <div class="panel panel-default panel-table col-md-12">
         <div class="panel-heading">
            <div class="row">
               <div class="col-md-12">
                  <h3 class="panel-title">Delivery Boy Report</h3>
			
				  
				
				   <div style="float:right">
			  <?php
			  /*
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
				}*/
				
			    
			  ?>
			</div>
               </div>
               
            </div>
         </div>
		 
		 <div class="panel-body col-md-12">
		    
			<div id="rider_links">
				
			</div>
					
				  
            <table style="font-size:0.9em; color:black" class="table table-striped table-bordered table-list col-md-12">
               <thead>
                  <tr>
                    
					 
					 <th>S. No</th>
					 <th>Branch</th>
					 <th>Delivery Boy</th>
					 <th>Mobile</th>
                     <th>Delivered</th>
					 <th>Total OFD Shipments By Branch</th>
					 <th>Total Shipments Receieved in Branch</th>
                  </tr>
               </thead>
               <?php
                    $i = 0;
					if(!empty($results))
					{
						
					    ?>
            				@foreach($results as $row)
            				  <tr>
            				      <td> <?php echo $i; $i++ ?> </td>
            				      <td> {{ $row->branch }} </td>
            				      <td> {{ $row->delivery_boy }} </td>
            				      <td> {{ $row->mobile }} </td>
            				     
            				      <td> {{ $row->delivered }} </td>
								  <td> 
                                     <?php
									   if(!empty($total_ofd_array))
									   {
										 if(array_key_exists(strtolower($row->branch),$total_ofd_array))
										 {
										   	echo $total_ofd_array[strtolower($row->branch)]; 
										 }	
                                         else
										 {
											 echo '-';
										 }											 
									   }
									   else
									   {
										   echo '--';
									   }
									 ?>
								  </td>
								   <td> 
                                     <?php
									   if(!empty($total_shipments_recieved_array))
									   {
										 if(array_key_exists(strtolower($row->branch),$total_shipments_recieved_array))
										 {
										   	echo $total_shipments_recieved_array[strtolower($row->branch)]; 
										 }	
                                         else
										 {
											 echo '-';
										 }											 
									   }
									   else
									   {
										   echo '--';
									   }
									 ?>
								  </td>
            				 </tr>
            				@endforeach 
            				<?php
                    }
                    ?>
               </tbody>
               
            </table>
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
  
  
   
function download_wait()
{
	document.getElementById('download_wait').style.display = "block";
}

  
   
   
</script>
@endsection