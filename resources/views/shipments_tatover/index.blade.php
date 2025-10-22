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
        <div class="col-md-5" style="margin-bottom:15px">

         <div class="form-group">
            <label for="datepicker_from" class="col-md-5 control-label">Shipment Status:</label>
            <div class="col-md-7">
               <select name="shipment_status" class="form-control">
					
					  <option value="">Select shipment status </option>
					  
					  <option value="In Transit" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'In Transit')) ? 'selected' : '') ?> >In Transit</option>
					  
					  <option value="Shipment Received At BRANCH" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'Shipment Received At BRANCH')) ? 'selected' : '') ?> >Shipment Received At BRANCH</option>
					  
					  <option value="Out for Delivery" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'Out for Delivery')) ? 'selected' : '') ?>  >Out for Delivery</option>
					
					  <option value="Process to be RTO" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'Process to be RTO')) ? 'selected' : '') ?> >Process to be RTO</option>
					  
					  <option value="RTO Initiated" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'RTO Initiated')) ? 'selected' : '') ?> >RTO Initiated</option>
					  
					  <option value="RTO - Pending To Transit" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'RTO - Pending To Transit')) ? 'selected' : '') ?> >RTO - Pending To Transit</option>
					  
					  <option value="RTO - Transit to HUB" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'RTO - Transit to HUB')) ? 'selected' : '') ?> >RTO - Transit to HUB</option>
					  
					  <option value="RTO - Received By HUB" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'RTO - Received By HUB')) ? 'selected' : '') ?> >RTO - Received By HUB</option>
					  
					  <option value="RTO OFD" <?php echo ((isset($_GET['shipment_status']) &&  ($_GET['shipment_status'] == 'RTO OFD')) ? 'selected' : '') ?> >RTO OFD</option>
					  
					  
					</select>
            </div>
         </div>
        </div>
        
        
		
        <div class="col-md-4" style="margin-bottom:15px">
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
    
      <div class="panel panel-default panel-table col-md-12">
         <div class="panel-heading">
            <div class="row">
               <div class="col-md-12">
                  <h3 class="panel-title">Shipments TAT Over</h3>
			          
			            <div style="float:right">
		  <?php 
            $src = "shipments_tat_over/export?";
			if(!empty($shipment_status))
				$src = $src . 'shipment_status='.$shipment_status.'&'; 
			if(!empty($branchy))
				$src = $src . 'branch='.'&';
		  ?>
		  <a href="<?php echo $src ?>">Export</a>
		</div>
				 
               </div>
               
            </div>
         </div>
		 
		 <div class="panel-body col-md-12">
		    
		    <table style="font-size:0.9em; color:black" class="table table-striped table-bordered table-list col-md-12">
               <thead>
                  <tr>
                     <!-- <th><em class="fa fa-cog"></em></th>-->
                     <!--<th class="hidden-xs">ID</th>-->
					 
					 <th>S. No</th>
					 <th>Branch</th>
					 <th>AWB</th>
					 <th>Client Name</th>
					 <th>Payment mode</th>
					 <th>Collectable Value</th>
					 <th>Current status</th>
					 <th>No Of Attempts</th>
					 <th>Created At</th>
					 <th>Updated At</th>
			    <tbody>
			    <?php
			      if(!empty($all_data))
			      {
			         $i = 0;
			         foreach($all_data as $key => $value)
			         {
			         ?>
			           
			               <?php
			                 foreach($value as $key_1 => $value_1)
			                 {
			                     ?>
			                          <tr>
			                          <td><?php echo $i; ?></td>
									  <td><?php echo $key; ?></td>
			                          <td><?php echo $value_1['awb']; ?></td>
                		              <td><?php echo $value_1['customer_name']; ?></td>
                		              <td><?php echo $value_1['payment_mode']; ?></td>
                		              <td><?php echo $value_1['collectable_value']; ?></td>
                		              <td><?php echo $value_1['current_status']; ?></td>
                		              <td><?php echo $value_1['no_of_attempts']; ?></td>
                		              <td><?php echo $value_1['created_at']; ?></td>
                		              <td><?php echo $value_1['updated_at']; ?></td>
                                       </tr>
			                     <?php
								 $i++;
			                 }
			               ?>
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
   
   

  
   
   
</script>
@endsection