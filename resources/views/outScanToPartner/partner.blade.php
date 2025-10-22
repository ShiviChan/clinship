@extends('layouts.app')
@section('content')

<div class="container-fluid">
  <div id="page-wrapper" class="page-wrapper-cls">
    <div id="page-inner">
      <div class="row">
        <div class="col-md-12">
          <div>
            <div class="panel panel-default">
              <div class="panel-heading"> Step 2 : HUB : Out Scan To Delivery Partner
                
              </div>
              <div class="panel-body">
                                      

                <form class="form-horizontal form-prevent-multiple-submits" role="form" method="POST" action="/out-scan-v2-partner">
                  {{ csrf_field() }}
                  <input type="hidden" name="action" value="show" />
                  <div class="row">
                    <div class="col-md-4 col-md-offset-4">
                    <div class="form-group{{ $errors->has('partner') ? ' has-error' : '' }}">
                    
                     
                     <div class="col-md-6">
                      <label for="partner" class="control-label">Select Partner:</label><br><br>
                      <select id="partner" class="form-control" name="partner" required autofocus>
                          <option value="">None</option>
                          <option value="Delhivery" @if(isset($_POST['partner']) &&  ($_POST['partner'] == 'Delhivery')) selected  @endif >Delhivery</option>
                          <option value="Shadowfax" @if(isset($_POST['partner']) &&  ($_POST['partner'] == 'Shadowfax')) selected  @endif >Shadowfax</option>
                      </select>
                      @if ($errors->has('WOW')) <span class="help-block"> <strong>{{ $errors->first('WOW') }}</strong> </span> @endif 
                    </div>
                    </div>
                           
                             
                            
                  </div>

                  </div>
                  <div class="form-group{{ $errors->has('txtwaybill') ? ' has-error' : '' }}">
                    <div class="col-md-4 col-md-offset-4">
                     <label for="txtwaybill" class="control-label">Enter Waybills:</label><br><br>
                      <textarea id="txtwaybill" type="text" rows="6" cols="6"  class="form-control" name="txtwaybill" placeholder="Please Enter/Scan multiple Waybill Numbers" required  autofocus></textarea>
                      @if ($errors->has('txtwaybill')) <span class="help-block"> <strong>{{ $errors->first('txtwaybill') }}</strong> </span> @endif 
                    </div>
                          
                 </div>
                  
                  <div class="form-group">
                    <div class="col-md-2 col-md-offset-4">
                      <button type="submit" class="btn btn-primary button-prevent-multiple-submits"> Submit </button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
            <div class="panel panel-default">
              <div class="panel-heading"> Message Log </div>
              <div class="panel-body">

                      @if(isset($notfounds) && !empty($notfounds))
            					<div class="col-md-12 col-md-offset-0 alert alert-danger">  Consignment Not Found for Waybill no: 
            						 @foreach($notfounds as $notfound)
            							<strong>{{$notfound}}, </strong>
            						 @endforeach  <br />
            					  <br />
            					</div>
            					@endif
                    	@if(isset($errorMsgs) && !empty($errorMsgs))
                    <div class="col-md-12 col-md-offset-0 alert alert-danger">  Consignments: 
                         @foreach($errorMsgs as $errorMsg)
                         	<strong>{{$errorMsg}}, </strong>
                         @endforeach
                          cannot be processed ! Reasons : Steps missing / Already attempted / Cancelled by client. Please check these consignment's History.
                           <br />
                      <br />
                    </div>
                      @endif
                    	@if(isset($apiError) && !empty($apiError))
                    <div class="col-md-12 col-md-offset-0 alert alert-danger"> Following consignments cannot be processd! Reason: API error. <br>
                      @foreach($apiError as $key => $value)
                       	<strong>{{$key}} - </strong>{{$value}} <br>
                      @endforeach
                           <br />
                      <br />
                    </div>
                      @endif
                      @if(isset($success) && !empty($success))
                    <div class="col-md-12 col-md-offset-0 alert alert-success">  Consignments: 
                         @foreach($success as $key => $value)
                          @php $partner = $value @endphp
                          <strong>{{$key}}, </strong>
                         @endforeach
                          have been successfully sent to {{$partner}}.
                      <br />
                      <br />
                    </div>
                      @endif
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script type="text/ecmascript">
    $(document).ready(function(){

     $("#tbUser").on('click','.btnDelete',function(){
           $(this).closest('tr').remove();
           $('#counter').html(function(i, val) { return +val-1 });
           if($('#counter').html() < 1)                            
            $('#Btnsubmit').hide();

         });

    });
	

</script>

@endsection