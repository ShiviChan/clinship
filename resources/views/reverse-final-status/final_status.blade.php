@extends('layouts.app')

@section('content')

<script>

   function getComboA(selectObject) {

       var value = selectObject.value;  

       if(value == 'Reverse Delivered'){

   

       //Show

             document.getElementById('remarks-delivered').style.display = 'block';

   

       //Hide

             document.getElementById('remarks-others').style.display = 'none';

   

       //Active

             document.getElementById("remarks-delivered").disabled = false;

   

       //Inactive

             document.getElementById("remarks-others").disabled = true;

   

       }else{

   

       //Show

             document.getElementById('remarks-others').style.display = 'block';

   

       //Hide

             document.getElementById('remarks-delivered').style.display = 'none';

   

       //Active

             document.getElementById("remarks-others").disabled = false;          

   

       //Inactive

             document.getElementById("remarks-delivered").disabled = true;

   

       }

   }

</script>

<div class="container-fluid">

   <div id="page-wrapper" class="page-wrapper-cls">

      <div id="page-inner">

         <div class="row">

            <div class="col-md-12">

               <div>

                  <div class="panel panel-default">

                     <div class="panel-heading">

                        HUB : Reverse Final Status

                     </div>

                     <div class="panel-body">

                        <form class="form-horizontal" role="form" method="POST" action="/reverse-final-status-process">

                           {{ csrf_field() }}

                           <input type="hidden" name="action"     value="show" />

                           <div class="form-group">

                              <label for="exampleInputEmail1" class="col-md-4 control-label">Status</label> 

                              <div class="col-md-6">

                                 <select id="status"  onchange="getComboA(this)"  class="form-control" name="status" value="{{ old('status') }}" required autofocus>

                                    <option value="" >Please Select Consignment Status</option>

                                    <option value="Reverse Delivered" title="" >Reverse Delivered</option>

                                    <option value="Reverse Undeliverd" title="" >Reverse Undeliverd</option>

                                 </select>

                                 <!--     

                                    <input id="bagIdValue" type="hidden" name="drs_id" /> onchange='document.getElementById("bagIdValue").value = this.options[this.selectedIndex].title;'

                                    -->

                              </div>

                           </div>

                           <div class="form-group{{ $errors->has('remarks') ? ' has-error' : '' }}">

                              <label for="remarks" class="col-md-4 control-label">Remarks</label>

                              <div class="col-md-6">

                                 <textarea id="remarks-delivered" class="form-control" name="remarks" placeholder="optional"  autofocus>{{ old('remarks') }}</textarea>

                                 <select id="remarks-others"   class="form-control" name="remarks" value="{{ old('remarks') }}" style="display:none;" required autofocus>

                                    <option value="" >Please Select Undelivered remarks</option>

                                    <option value="Damaged Shipment" title="" >Damaged Shipment</option>

                                    <option value="Open Shipment" title="" >Open Shipment</option>

                                    <option value="SLA Breached" title="" >SLA Breached</option>

                                 </select>

                                 @if ($errors->has('remarks'))

                                 <span class="help-block">

                                 <strong>{{ $errors->first('remarks') }}</strong>

                                 </span>

                                 @endif

                              </div>

                           </div>

                           <div class="form-group">

                              <label for="exampleInputEmail1" class="col-md-4 control-label">Waybill</label> 

                              <div class="col-md-6">

                                 <textarea name="awbs" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybill" class="form-control" placeholder="Scan waybill and press submit button." style="height:150px;" required></textarea><br>

                              </div>

                           </div>

                           <div class="form-group">

                              <div class="col-md-6 pull-right">

                                 <input type="submit" name="ctl00$ContentPlaceHolder1$btnsbmit" value="Submit" onclick="javascript:WebForm_DoPostBackWithOptions(new WebForm_PostBackOptions(&quot;ctl00$ContentPlaceHolder1$btnsbmit&quot;, &quot;&quot;, true, &quot;&quot;, &quot;&quot;, false, false))" id="ctl00_ContentPlaceHolder1_btnsbmit" class="btn btn-info">

                              </div>

                           </div>

                        </form>

                     </div>

                  </div>

                  <div class="panel panel-default">

                     <div class="panel-heading">

                        Message Log

                     </div>

                     <div class="panel-body">

                        @if(Session::has('success_message'))

                        <div class="alert alert-info">

                           <a class="close" data-dismiss="alert">×</a>

                           <strong>Heads Up!</strong> {!!Session::get('success_message')!!}

                        </div>

                        @endif

                        @if(Session::has('error_message'))

                        <div class="alert alert-info">

                           <a class="close" data-dismiss="alert">×</a>

                           <strong>Heads Up!</strong> {!!Session::get('error_message')!!}

                        </div>

                        @endif

                        <div class="form-group">

                           <span id="ctl00_ContentPlaceHolder1_lblmsg" style="color:Red;"></span>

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

</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>

@endsection