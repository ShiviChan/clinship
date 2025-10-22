@extends('layouts.app')
@section('content')

<div class="container-fluid">
  <div class="row">
    <div class="col-xs-8 col-xs-offset-2">
      <!--<div class="input-group">
        <div class="input-group-btn search-panel">
          <button type="button" class="btn btn-default" > <span id="search_concept"><strong>Instant Search</strong></span> </button>
        </div>
        <input type="text" class="form-control" name="x" id="search_box" placeholder="Search Employee" onkeyup="up()" onkeydown="down()">
        <span class="input-group-btn">
        <button class="btn btn-default" type="button"><i class="fa fa-search" aria-hidden="true"></i> </button>
        </span> </div>-->
    </div>
  </div>
  
  <div class="row" id="search-results">
    <div class="col-md-11 col-md-offset-1">
      <div class="row">
        <form method="GET" action="/show-attendances-report" >
          
          <div class="col-md-3">
            <div class="form-group">
              <label for="datepicker_from" class="col-md-3 control-label" style="padding-top: 8px;">Month:</label>
              <div class="col-md-9">
                <input class="form-control" type="text" name="currMonth" id="datepicker_from" placeholder="Select Month">
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <div class="col-md-3 col-md-offset-0">
                <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
              </div>
            </div>
          </div>
        </form>
      </div>
      <br />
      <div class="panel panel-default panel-table">
        <div class="panel-heading">
          <div class="row">
            <div class="col col-xs-7">
              <h4 style="text-align: right;">Attendance Report - All Branches</h4>
            </div>
            <div class="col col-xs-5 text-right">  <a href="/show-attendances-report/exportExcel?currMonth=<?php if(isset($_GET['currMonth'])) { echo  $_GET

['currMonth']; } ?>&designation=<?php if(isset($_GET['designation'])) { echo  $_GET['designation']; } ?>">
              <button type="button" class="btn btn-sm btn-primary btn-create">Export</button>
              </a> </div>
          </div>
        </div>
        <div class="panel-body">
          <table class="table table-striped table-bordered table-list smFont">
            <thead>
              <tr>
              <th><em class="fa fa-cog"></em></th>  
              <th>Branch</th>
              <th>Branch<br>Managers</th>
              <th>Branch Managers<br>Present</th>
              <th>Supervisors</th>
              <th>Supervisors<br>Present</th>
              <th>Asst.<br>Supervisors</th>
              <th>Asst. Supervisors<br>Present</th>
              <th>Riders (Perm / Temp)</th>
              <th>Riders Present (Perm / Temp)</th>
              </tr>
            </thead>
            <tbody>
            <?php 
             $totalBranches = $totalSupervisors = $totalSupervisorsPresent = $totalRiders = $totalPermRiders = $totalTempRiders = $totalRidersPresent = $totalPermRidersPresent = $totalTempRidersPresent = $totalAsstSupervisors = $totalAsstSupervisorsPresent = $totalBranchManagers = $totalBranchManagersPresent =0;
             ?>  
            @foreach($branchReport as $key => $value)
            <?php
                $totalBranches = $totalBranches + 1;
                $totalBranchManagers = $totalBranchManagers + $value['branchManagers'];
                $totalBranchManagersPresent = $totalBranchManagersPresent + $value['branchManagersPresent'];
                $totalSupervisors = $totalSupervisors + $value['supervisors'];
                $totalSupervisorsPresent = $totalSupervisorsPresent + $value['supPresent'];
                $totalAsstSupervisors = $totalAsstSupervisors + $value['asstSupervisors'];
                $totalAsstSupervisorsPresent = $totalAsstSupervisorsPresent + $value['asstSupPresent'];

                $totalRiders = $totalRiders + $value['totalRiders'];
                $totalPermRiders = $totalPermRiders + $value['ridersPerm'];
                $totalTempRiders = $totalTempRiders + $value['ridersTemp'];
                $totalRidersPresent = $totalRidersPresent + $value['ridPresentPerm'] + $value['ridPresentTemp'];
                $totalPermRidersPresent = $totalPermRidersPresent + $value['ridPresentPerm'];
                $totalTempRidersPresent = $totalTempRidersPresent + $value['ridPresentTemp'];
              ?>
              <tr>
                <td><a href="#">Detailed Report</a></td>
                 <td>{{ $key }}</td>
                 <td>{{ $value['branchManagers'] }}</td>
                 <td>{{ $value['branchManagersPresent'] }}</td>
                 <td>{{ $value['supervisors'] }}</td>
                 <td>{{ $value['supPresent'] }}</td>
                 <td>{{ $value['asstSupervisors'] }}</td>
                 <td>{{ $value['asstSupPresent'] }}</td>
                 <td>{{ $value['totalRiders'] }} ( {{ $value['ridersPerm'] }} / {{ $value['ridersTemp'] }} ) </td>
                 <td>{{ $value['ridPresentPerm'] +  $value['ridPresentTemp'] }} ( {{ $value['ridPresentPerm'] }} / {{ $value['ridPresentTemp'] }} )</td>
                 
              </tr>
                @endforeach

                <tr>
                  <td align="right"><strong>Total Count - </strong></td>
                  <td><strong>{{ $totalBranches }}</strong></td>
                  <td><strong>{{ $totalBranchManagers }}</strong></td>
                  <td><strong>{{ $totalBranchManagersPresent }}</strong></td>
                  <td><strong>{{ $totalSupervisors }}</strong></td>
                  <td><strong>{{ $totalSupervisorsPresent }}</strong></td>
                  <td><strong>{{ $totalAsstSupervisors }}</strong></td>
                  <td><strong>{{ $totalAsstSupervisorsPresent }}</strong></td>
                  <td><strong>{{ $totalRiders }} ( {{ $totalPermRiders }} / {{ $totalTempRiders }} )</strong></td>
                  <td><strong>{{ $totalRidersPresent }} ( {{ $totalPermRidersPresent }} / {{ $totalTempRidersPresent }} )</strong></td>
                  
                </tr>
              </tbody>
          </table>
              <div style="clear: both;">&nbsp;</div>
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
   
   if(getUrlParameter('currMonth')){
   var currMonth = new Date(getUrlParameter('currMonth'));
   
   }else{
   var currMonth = new Date();
   }
   
       $( "#datepicker_from" ).datepicker({
           changeMonth: true,
           changeYear: true,
       showButtonPanel: true,
           dateFormat : 'MM yy',
       onClose: function(dateText, inst) { 
                $(this).datepicker('setDate', new Date(inst.selectedYear, inst.selectedMonth, 1));
            }
       }).datepicker("setDate", currMonth);
   
     });
</script>

@endsection