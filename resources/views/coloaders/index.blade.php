@extends('layouts.app')



@section('content')
<div class="container-fluid">
<div class="row"  id="search-results">

  <div class="col-md-11 col-md-offset-1">
    <h4>Toatal Records Found : {{ $coloaders->total() }} </h4>
    <div class="panel panel-default panel-table">
      <div class="panel-heading">
        <div class="row">
          <div class="col col-xs-6">
            <h3 class="panel-title">Co Loaders</h3>
          </div>
          <div class="col col-xs-6 text-right"> <a href="/coloaders/create">
            <button type="button" class="btn btn-sm btn-primary btn-create">Add New Co-Loader</button>
            </a> </div>
        </div>
      </div>
      <div class="panel-body">
        <table class="table table-striped table-bordered table-list">
          <thead>
            <tr>
              @if(Auth::user()->usename  == 'hub-admin')
              <th ><em class="fa fa-cog"></em></th>
              @endif
              <!--<th class="hidden-xs">ID</th>-->
              <th>Co-Loader Name</th>
              <th>Created By</th>
              <th>Created Date</th>
              <th>Updated Date</th>
            </tr>
          </thead>
          @forelse($coloaders as $coloader)
          <tbody>
            <tr>
              @if(Auth::user()->usename  == 'hub-admin')
              <td align="center">
                
                <a class="btn btn-default" href="/coloaders/{{ $coloader->id }}/edit" ><em class="fa fa-pencil"></em></a>
                <form action="/coloaders/{{ $coloader->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to delete?')" >
                  {{ csrf_field() }} {{ method_field('DELETE') }}
                  <button type="submit" class="btn btn-danger"><em class="fa fa-trash" ></em></button>
                </form>
              </td>
              @endif
              <td>{{ $coloader->name }}</td>
              <td>{{ $coloader->created_by }}</td>
              <td>{{ $coloader->created_at->format('Y-m-d g:i A') }}</td>
              <td>{{ $coloader->updated_at->format('Y-m-d g:i A') }}</td>
            </tr>
          </tbody>
          @empty

          <tbody>
            <tr>
              <td align="left" colspan="5">No Co-Loaders.</td>
            </tr>
          </tbody>
          @endforelse
        </table>
      </div>
      <div class="panel-footer">
        <div class="row">
          <div class="col col-xs-4">Page {{ $coloaders->currentPage() }} of {{ $coloaders->lastPage()  }} </div>
          <div class="col col-xs-8 pull-right">
            <ul class="pagination hidden-xs pull-right">
              {{ $coloaders->appends(request()->input())->links() }}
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