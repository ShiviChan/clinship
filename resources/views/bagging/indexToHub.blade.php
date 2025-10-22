@extends('layouts.app')

@section('content')
<div class="container-fluid" style="margin-top:110px;">
<div class="row">
  <div class="col-xs-11 col-xs-offset-1">
    <form method="GET" action="/bagging-hub" >
      <div class="form-group">
        <label for="to_branch" class="col-md-1 control-label">Created Date:</label>
        <div class="col-md-2">
          <input class="form-control" type="text" name="date" id="datepicker" placeholder="yyyy-mm-dd">
        </div>
      </div>
      <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
    </form>
  </div>
</div>
<div class="row">
  <div class="col-xs-8 col-xs-offset-4"> <img id="loading" src="{{URL::asset('/image/loading-dash.gif')}}" style="display:none" alt="Loading..." height="200" width="250"> </div>
</div>
<div class="row"  id="search-results">
  <div class="col-md-11 col-md-offset-1">
    <h4>Toatal Records Found : {{ $bags->total() }} </h4>
    <div class="panel panel-default panel-table">
      <div class="panel-heading">
        <div class="row">
          <div class="col col-xs-6">
            <h3 class="panel-title">Bags - HUB To HUB</h3>
          </div>
          <div class="col col-xs-6 text-right"> <a href="/bagging/create">
            <button type="button" class="btn btn-sm btn-primary btn-create">Add New</button>
            </a> </div>
        </div>
      </div>
      <div class="panel-body">
        @if(Session::has('error_message'))
          <div class="alert alert-danger"><em> {!! session('error_message') !!}</em></div>
        @endif

        @if (Session::has('success'))
            <div class="alert alert-success"><em> {{ Session::get('success') }}</em></div>
        @endif
        <form class="form-horizontal form-prevent-multiple-submits" id="assignColoader" role="form" method="POST" action="/coloader-intransit">
          {{ csrf_field() }}
        <table class="table table-striped table-bordered table-list">
          <thead>
            <tr>
              <th align="center"><input type="checkbox" id="checkAll" ></th>
              <!--<th class="hidden-xs">ID</th>-->
              <th>Bag Code</th>
              <th>Seal Number</th>
              <th>To HUB</th>
              <th>Total Consignments</th>
              <th>Bag Satus</th>
              <th>Created Date</th>
              <th>Updated Date</th>
            </tr>
          </thead>
          @forelse($bags as $bag)
          <tbody>
            <tr>
            @if (count($bag->bag_consignments) >= 1)
              <td align="center">
                <?php if($bag->in_transit != 1) { ?> 
                  <input type="checkbox" name="transitBags[]" value="<?php echo $bag->id ?>">
                <?php } ?>  
                </td>
              <td>{{ $bag->bag_code }}</td>
              <td>{{ $bag->seal_number }}</td>
              <td>{{ $bag->to_branch }}</td>
              <td>{{ count($bag->bag_consignments) }}</td>
              <td>@if($bag->in_transit && !$bag->is_verified) In Transit @elseif($bag->in_transit && $bag->is_verified) Verified  @else  Processing  @endif</td>
              <td>{{ $bag->created_at->format('Y-m-d g:i A') }}</td>
              <td>{{ $bag->updated_at->format('Y-m-d g:i A') }}</td>
            @endif
            </tr>
          </tbody>
          @empty
          <tbody>
            <tr>
              <td colspan="8">No bags.</td>
            </tr>
          </tbody>
          @endforelse
        </table>

        @if(!empty($bags) && count($bags) >= 1)
        <div id="Btnsubmit" class="row" >
          <div class="col-md-11 ">
            <div class="row">
              <div class="col-md-6 "></div>
             <div class="form-group">
                <label for="drs_code" class="col-md-2 control-label" style="text-align:right;padding-top: 7px;">Select Co-Loader</label> 
                <div class="col-md-4">
                   <select class="form-control" name="coloader_name" value="{{ old('coloader_name') }}" onchange='document.getElementById("coLoaderName").value = this.options[this.selectedIndex].title;' required autofocus>
                      <option value="" >Select</option>
                      @foreach($coloaders as $coloader):
                      <option value="{{ $coloader->id }}" title="{{ $coloader->name }}" >{{ $coloader->name }}</option>
                      @endforeach
                   </select>
                </div>
             </div>
            </div>

          </div>
          <div class="col-md-1 ">
            <div class="form-group">
              <input id="coLoaderName" type="hidden" name="coLoaderName" />
              <input id="urlToRedirect" type="hidden" name="urlToRedirect" value="{{$urlToRedirect}}" />
               <button type="submit" class="btn btn-primary button-prevent-multiple-submits pull-right" style="margin-right: 15px" >
               Submit
               </button>
            </div>
          </div>                        
      </div>
      @endif
    </form>
      </div>
      <div class="panel-footer">
        <div class="row">
          <div class="col col-xs-4">Page {{ $bags->currentPage() }} of {{ $bags->lastPage()  }} </div>
          <div class="col col-xs-8 pull-right">
            <ul class="pagination hidden-xs pull-right">
              {{ $bags->appends(request()->input())->links() }}
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div id="loader"></div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script async defer >

$.noConflict();  //Not to conflict with other scripts

jQuery(document).ready(function($) {
      
      $('#loader').hide();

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

    $('#checkAll').click(function () {    
     $('input:checkbox').prop('checked', this.checked);    
 });

      //var spinner = $('#loader');
  $(function() {
    $('#assignColoader').submit(function(e) {
      $('#loader').show();
    });
  });

  });

  </script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection 