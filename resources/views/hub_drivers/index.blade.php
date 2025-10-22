@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="row" id="search-results">

    <div class="col-md-10 col-md-offset-1">
      <div class="panel panel-default panel-table">
        <div class="panel-heading">
          <div class="row">
            <div class="col col-xs-6">
              <h3 class="panel-title">{{ Auth::user()->username }} Riders</h3>
            </div>
            <div class="col col-xs-6 text-right"> <a href="/hub_drivers/create">
                <button type="button" class="btn btn-sm btn-primary btn-create">Add New Rider</button>
              </a> </div>
          </div>
        </div>
        <div class="panel-body">
          <table class="table table-striped table-bordered table-list">
            <thead>
              <tr>
                <th>S. No.</th>
                <th>Rider Name</th>
                <th>Mobile Number</th>
                <th>Vehicle Number</th>
                <th>Linked with</th>
                <th>Added Date</th>
                <th>Updated Date</th>
              </tr>
            </thead>
            <?php $i = 1; ?>
            @forelse($drivers as $driver)
            <tbody>
              <tr>
                <td>{{ $i }}</td>
                <td>{{ $driver->driver_name }}</td>
                <td>{{ $driver->mobile }}</td>
                <td>{{ $driver->vehicle_number }}</td>
                <td>{{ $driver->branch }}</td>
                <td>{{ $driver->created_at->format('Y-m-d g:i A') }}</td>
                <td>{{ $driver->updated_at->format('Y-m-d g:i A') }}</td>
              </tr>
            </tbody>
            <?php $i++; ?>
            @empty
            <tbody>
              <tr>
                <td colspan="6">
                  <p>No riders found.</p>
                </td>
              </tr>
            </tbody>
            @endforelse
          </table>
        </div>
        <div class="panel-footer">
          <div class="row">
            <div class="col col-xs-4">Page {{ $drivers->currentPage() }} of {{ $drivers->lastPage()  }} </div>
            <div class="col col-xs-8 pull-right">
              <ul class="pagination hidden-xs pull-right">
                {{ $drivers->appends(request()->input())->links() }}
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
  <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
  <script>
    $.noConflict(); //Not to conflict with other scripts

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



      if (getUrlParameter('date')) {

        var date = getUrlParameter('date');



      } else {

        var date = new Date();

      }





      $("#datepicker").datepicker({

        changeMonth: true,

        changeYear: true,

        dateFormat: 'yy-mm-dd',

        defaultDate: new Date(),

      }).datepicker("setDate", date);

    });
  </script>
  @endsection