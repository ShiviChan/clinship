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
	    
		 
	   
	  </div>
	   
	   <div style="float:right">
	        <?php
	    $src = "branch_wise_report/export?";
		$src2 = "branch_wise_report/detailed_export?";
		if(!empty($date_from) && !empty($date_to))
		{
			$src = $src . 'date_from='. $date_from.'&';
			$src = $src . 'date_to=' . $date_to.'&';
			$src2 = $src2 . 'date_from='. $date_from.'&';
			$src2 = $src2 . 'date_to=' . $date_to.'&';
		}
		if(!empty($branchy))
		{
			$src2 = $src2 . 'branch='.$branchy.'&'; 
			$src2 = $src2 . 'branch='.$branchy.'&'; 
		}
		
		echo "<a href='$src'>Export</a>";
		echo " | ";
		echo "<a href='$src2'>Detailed Export</a>";
		
		
	  ?>
	   </div>
	 
	  <div style="clear:float"></div>
	  <br>
	  
      <div class="panel panel-default panel-table col-md-12">
         <div class="panel-heading">
            <div class="row">
               <div class="col-md-12">
                  <h3 class="panel-title">Branch Wise Data</h3>
			
				  <div>
				  <br>
			         <?php
					   if(!empty($total_shipment_receieved_count))
					     echo "Shipments recieved - ".$total_shipment_receieved_count. "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					   else
						  echo "Shipments recieved - 0 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					  
					  if(!empty($total_ofd_count))
					     echo "OFD - ".$total_ofd_count. "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					   else
						  echo "OFD - 0 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					  
					  if(!empty($total_delivered_count))
					     echo "Delivered - ".$total_delivered_count. "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					   else
						  echo "Delivered - 0 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					  
					  
					  if(!empty($total_undelivered_count))
					     echo "Undelivered - ".$total_undelivered_count. "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					   else
						  echo "Undelivered - 0 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					  
					  
					  if(!empty($total_ofd_not_closed_count))
					     echo "OFD Not Closed - ".$total_ofd_not_closed_count. "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					   else
						  echo "OFD Not Closed - 0 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
					       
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
                    
					 
					 <th>Branch</th>
					 <th>Shipments Recieved</th>
					 <th>OFD</th>
					 <th>Delivered</th>
                     <th>Undelivered</th>
					 <th>OFD Not Closed</th>
				 </tr>
               </thead>
               <?php
                    $i = 0;
					if(!empty($all_data))
					{
						foreach($all_data as $key => $value)
						{
							
					    ?>
            				
            				  <tr>
							  
            				      <td> <?php echo ucfirst($key) ?> </td>
            				      <td> <?php echo $value['total_shipments_recieved'] ?> </td>
            				      <td> <?php echo $value['total_ofd'] ?> </td>
            				     
            				      <td> <?php echo $value['delivered'] ?> </td>
								  <td> 
								      <?php
  									     echo $value['undelivered']; 
									  ?> 
								  </td>
								  <td> <?php echo $value['ofd_not_closed'] ?> </td>
								   
            				 </tr>
            			
            				<?php
							
						}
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