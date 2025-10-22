@extends('layouts.app')
@section('content')
<div class="container-fluid">

<div class="row"  id="search-results">
   <div class="col-md-12">
    
      <div class="row">  
      <form method="GET" >

<div class="row">
        <div class="col-md-4">

         <div class="form-group" style="margin-bottom:10px">
            <label for="datepicker_from" class="col-md-5 control-label">Updated From Date:</label>
            <div class="col-md-7">
               <input class="form-control" type="text" name="date_from" id="datepicker_from" placeholder="yyyy-mm-dd" value="<?php echo (!empty($date_from) ? $date_from : '') ?>">
            </div>
         </div>
        </div>
        
        <div class="col-md-4" style="margin-bottom:10px"> 
         <div class="form-group">
            <label for="datepicker_to" class="col-md-5 control-label">Updated To Date:</label>
            <div class="col-md-7">
               <input class="form-control" type="text" name="date_to" id="datepicker_to" placeholder="yyyy-mm-dd" value="<?php echo (!empty($date_to) ? $date_to : '') ?>">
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
				  <option value="" selected>All</option>
                  @foreach($branches as $branch)
                  <option value="{{ ucfirst($branch->username) }}" @if(isset($_GET['branch']) &&  ($_GET['branch'] == ucfirst($branch->username))) selected  @endif>{{ ucfirst($branch->username) }}</option>
                  @endforeach
               </select>
            </div>
         </div>
        </div>
		
		
		<div class="col-md-4" style="margin-bottom:10px"> 
         <div class="form-group">
            <label for="datepicker_to" class="col-md-5 control-label">Rider Name</label>
            <div class="col-md-7">
               <input class="form-control" type="text" name="rider_name" placeholder="Rider name..."  value="<?php echo (!empty($rider_name) ? $rider_name : '') ?>">
            </div>
         </div>
        </div>
		
		
		
		<div class="col-md-4" style="margin-bottom:10px"> 
         <div class="form-group">
            <label for="datepicker_to" class="col-md-5 control-label">Rider Mobile</label>
            <div class="col-md-7">
               <input class="form-control" type="text" name="rider_mobile" placeholder="Rider Mobile..." value="<?php echo (!empty($rider_mobile) ? $rider_mobile : '') ?>">
            </div>
         </div>
        </div>



        <div class="col-md-4" style="margin-bottom:10px">

         <div class="form-group">
            <label for="datepicker_from" class="col-md-5 control-label">AWB</label>
            <div class="col-md-7">
               <input class="form-control" type="text" name="awb" placeholder="AWB..." value="<?php echo (!empty($awb) ? $awb : '') ?>">
            </div>
         </div>
        </div>


		 <div class="col-md-4">
         
        <div class="form-group">
          <div class="col-md-4">
           <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
          </div>
         </div>
      
        </div>

      </form>
      </div>      
      </p>
      
      <div class="panel panel-default panel-table col-md-12">
         <div class="panel-heading">
            <div class="row">
               <div class="col-md-12">
                  <h3 class="panel-title">Delivery Boy Recordings</h3>
			
				  
				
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
					 <th>AWB</th>
					 <th>Delivery Boy</th>
                     <th>Mobile</th>
                     <th>Created At</th>
                     <th>Recordings</th>
                     <th>Download</th>
                  </tr>
               </thead>
               <?php
                    $i = 0;
					if(!empty($recordings))
					{
					    ?>
            				@foreach($recordings as $row)
            				  <tr>
            				      <td> <?php echo $i; $i++ ?> </td>
            				      <td> {{ $row->branch }} </td>
            				      <td> {{ $row->awb }} </td>
            				     
            				      <td> {{ $row->delivery_boy_name }} </td>
            				      <td> {{ $row->mobile }} </td>
            				      <td> {{ $row->created_at }} </td>
            				      <td> 
            				          <audio controls style="width:300px; height:20px">
                                        <source src="<?php echo 'http://securaex2.com/app/'.$row->src ?>" type="audio/mpeg">
                                         browser does not support the audio element.
                                      </audio> 
                                  </td>
                                  <td>
                                      <a href="<?php echo 'http://securaex2.com/app/'.$row->src ?>">Download</a>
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
  
  
   


  
   
   
</script>
@endsection