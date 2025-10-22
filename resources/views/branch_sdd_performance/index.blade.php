@extends('layouts.app')
@section('content')
<div class="container-fluid">

<div class="row"  id="search-results">
   <div class="col-md-10 col-md-offset-1">
    
      <div class="row">  
      <form method="GET" >

<div class="row">
        
		
		<div class="col-md-4" style="margin-bottom:10px; margin-top:30px;">

         <div class="form-group">
            <label for="datepicker_from" class="col-md-5 control-label">From Date:</label>
                <div class="col-md-7">
               <input autocomplete="off" class="form-control" type="text" name="from_date" id="datepicker_from" placeholder="yyyy-mm-dd" value="<?php echo (!empty($from_date) ? $from_date : ''); ?>">
            </div>
         </div>
        </div>
        
        <div class="col-md-4" style="margin-bottom:10px; margin-top:30px;"> 
         <div class="form-group">
            <label for="datepicker_to" class="col-md-4 control-label">To Date:</label>
             <div class="col-md-8">
               <input autocomplete="off" class="form-control" type="text" name="to_date" id="datepicker_to" placeholder="yyyy-mm-dd" value="<?php echo (!empty($to_date) ? $to_date : '') ?>">
            </div>
         </div>
        </div>
		
       	<div class="col-md-4" style="margin-bottom:10px; margin-top:30px;"> 
         <div class="form-group">
		   <label for="to_branch" class="col-md-4 control-label">Branch:</label>
            <div class="col-md-8">
               <select id="to_branch" class="form-control" name="branch"   autofocus>
                  <option value="" selected>Select Branch</option>
				  <?php
				    if(!empty($users_results))
				    {
				  ?>
                  @foreach($users_results as $branches)
                  <option value="{{ ucfirst($branches->username) }}" @if(isset($_GET['branch']) &&  ($_GET['branch'] == ucfirst($branches->username))) selected  @endif>{{ ucfirst($branches->username) }}</option>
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
      <br />
      <div class="panel panel-default panel-table col-md-12">
         <div class="panel-heading">
            <div class="row">
               <div class="col-md-12">
                  <h3 style="margin-top:10px" class="panel-title">Branch SDD Report</h3>
			
				  
				
				   <div style="float:right">
			  
			 
					
			<?php
			    
				if(!empty($from_date) && !empty($to_date) && !empty($branch))
				{
					echo "<a style='float:right' href='branch_sdd_performance/export?from_date=$from_date&to_date=$to_date&branch=$branch'>Export</a>";
				}
				if(!empty($from_date) && !empty($to_date) && empty($branch))
				{
					echo "<a style='float:right' href='branch_sdd_performance/export?from_date=$from_date&to_date=$to_date&branch='>Export</a>";
				}
				if(empty($from_date) && empty($to_date) && !empty($branch))
				{
					echo "<a style='float:right' href='branch_sdd_performance/export?from_date=&to_date=&branch=$branch'>Export</a>";
				}
				if(empty($from_date) && empty($to_date) && empty($branch))
				{
					echo "<a style='float:right' href='branch_sdd_performance/export?from_date=&to_date=&branch='>Export</a>";
				}
				
			  ?>
			    
			  
			</div>
               </div>
               
            </div>
         </div>
		 
		 <div class="panel-body col-md-12">
		    
			
					
				  
<table style="color:black; font-size:0.9em" class="table table-striped table-bordered table-list">
          <thead>
            <tr>
              <th>Branch</th>
              <th>No Of shipments Received	</th>
              <th>OFD</th>
              <th>Delivered</th>
			  <th>Fresh</th>
			  <th>OLD</th>
			  <th>SDD Performance</th>
			  <th>Target</th>
            </tr>
          </thead>
          <tbody style="">
	      <?php
		    foreach($all_data as $key=>$value)
			{
				?>
				   <tr>
				     <td><?php echo ucfirst($key); ?></td>
					 <td>{{ $value['shipment_recieved'] }}</td>					 
					 <td>{{ $value['ofd'] }}</td>					 
					 <td>{{ $value['delivered'] }}</td>					 
					 <td>{{ $value['fresh_delivered'] }}</td>					 
                     <td>{{ $value['old_delivered'] }}</td>					 
					 <td>
					    <?php
						  if($value['shipment_recieved']==0)
						  {
							  echo '-';
						  }
						  else if($value['shipment_recieved'] > 0)
						  {
							  $performance = ( $value['fresh_delivered'] / $value['shipment_recieved']) * 100;
							  echo round($performance,2,PHP_ROUND_HALF_DOWN).'%';
						  }
						?>
					 </td>
					 <td>80%</td>
					</tr>
				<?php
			}
		  ?>  
	     </tbody>
        </table>         </div>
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
       }).datepicker();
   
       $( "#datepicker_to" ).datepicker({
           changeMonth: true,
           changeYear: true,
           dateFormat : 'yy-mm-dd',
       }).datepicker();
   
   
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