@extends('layouts.app')

@section('content')
<div class="container-fluid">


    <div class="row">
      <div class="col-xs-10 col-xs-offset-1">
        <h3 class="panel-title pull-right"><strong>Date :</strong> {{ \Carbon\Carbon::today()->format('d-m-Y') }}</h3>
      </div>
    </div>

    <div class="row"  id="search-results">

        <div class="col-md-10 col-md-offset-1">

            

<div class="row">  
      <form method="GET" action="/show-drs-closure-report" >

<div class="row">
        <div class="col-md-4">
         
         <div class="form-group">
            <label for="to_branch" class="col-md-4 control-label">Select Branch:</label>
            <div class="col-md-6">
               <select id="to_branch" class="form-control" name="branch" autofocus>
                  <option value="">All</option>
                  @foreach($branches as $branch)
                  <option value="{{ ucfirst($branch->branch) }}" @if(isset($_GET['branch']) &&  ($_GET['branch'] == $branch->branch)) selected  @endif >{{ ucfirst($branch->branch) }}</option>
                  @endforeach
                  <option value="TBA" @if(isset($_GET['branch']) &&  ($_GET['branch'] == 'TBA')) selected  @endif>TBA</option>
               </select>
            </div>
         </div>
        </div>

        <div class="col-md-4">
         <div class="form-group">
          
          <div class="col-md-2">
           <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
          </div>
          
         </div>
        </div>

</div>
<br>


      </form>
      </div> 

            <div class="row">
            <div class="panel panel-default panel-table">
              <div class="panel-heading">
                <div class="row">
                  <div class="col col-md-12 col-md-offset-0">
                    <h4 class="panel-title pull-left"><strong>DRS Found :</strong> {{ $drs->count() }} </h4>
                    
                    <div class="text-right">
                    <!--<a href="/consignments/create"><button type="button" class="btn btn-sm btn-primary btn-create">Add New</button></a> -->
                    <a href="/export-drs-closure-report?branch=<?php if(isset($_GET['branch'])) { echo  $_GET['branch']; } ?>"><button type="button" class="btn btn-sm btn-primary btn-create">Export</button></a>
                    
                  </div>
                  </div>
                  
                </div>
              </div>
              <div class="panel-body">
                    <table class="table table-striped table-bordered table-list">
                      <thead>
                        <tr>
                            <th>S. No.</th>
                            <th>DRS Code</th>
                            <th>Branch</th>
                            <th>Status</th>                            
                            <th>COD Cash</th>
                            <th>COD Digital</th>
                            <th>Total COD</th>
                        </tr> 
                      </thead>
                      @php
                       $i = 1
                      @endphp
                       <tbody> 
                @forelse($drs->sortBy('created_by') as $dr)
                              <tr>
                                <td align="center">{{ $i }}</td>
                                <td>{{ $dr->drs_code }}</td>
                                <td>{{ $dr->created_by }}</td>
                                <td>
                                    @if($dr->is_closed == 0)
                                      <span style="font-weight: bold; color: red">Open</span>
                                    @else
                                      <span style="font-weight: bold; color: green">Closed</span>
                                    @endif  
                                </td>
                                <td>
                                    @if($dr->cod_cash_sum_count == '')
                                      0
                                    @else
                                      Rs. {{ $dr->cod_cash_sum_count }}
                                    @endif
                                </td>                                
                                <td>
                                    @if($dr->cod_digital_sum_count == '')
                                      0
                                    @else
                                      Rs. {{ $dr->cod_digital_sum_count }}
                                    @endif
                                </td>
                                <td>Rs. {{ $dr->cod_cash_sum_count + $dr->cod_digital_sum_count }}</td> 
                              </tr>
                      @php
                       $i = $i + 1;
                      @endphp
                @empty
                </tbody>
                <tbody>  
                              <tr>
                                <td align="left" colspan="6">No Drs Found.</td>                           
                              </tr>

                      </tbody>
                @endforelse
                    </table>
              
              </div>
              <div class="panel-footer">

                <div class="row">
                 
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

if(getUrlParameter('date')){
var date = getUrlParameter('date');

}else{
var date = new Date();
}


    $( "#datepicker" ).datepicker({
        changeMonth: true,
        changeYear: true,
        dateFormat : 'yy-mm-dd',
        defaultDate: new Date(),
    }).datepicker("setDate", date);
  } );
  </script>

@endsection
