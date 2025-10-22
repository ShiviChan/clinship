@extends('layouts.app')
@section('content')

<div class="container-fluid">
   <div id="page-wrapper" class="page-wrapper-cls">
      <div id="page-inner">
         <div class="row">
            <div class="col-md-12">
               <div>
                  <div class="panel panel-default">
                     <div class="panel-heading">
                        Send Notifications
                     </div>
                        <br />
      @if ($errors->any())
          <div class="alert alert-danger">
              <ul>
                  @foreach ($errors->all() as $error)
                      <li>{{ $error }}</li>
                  @endforeach
              </ul>
          </div>
        @endif

        @if (\Session::get('success'))
            <div class="alert alert-success">
                <p>{{ \Session::get('success') }}</p>
            </div>
        @endif 
                     <div class="panel-body">
                        <form class="form-horizontal" role="form" method="post" action="{{url('send-notification')}}">
                           {{ csrf_field() }}
                          
                           <div class="form-group">
                              <label for="exampleInputEmail1" class="col-md-4 control-label">Branch</label> 
                              <div class="col-md-6">
                                 <select id="to_branch" class="form-control" name="branch[]" multiple="multiple"   autofocus>
                                    @foreach($branches as $branch)
                                    <option value="{{ ucfirst($branch->username) }}" {{!empty(request('branch')) && in_array( ucfirst($branch->username) , request('branch')) ? 'selected' : "" }}>{{ ucfirst($branch->username) }}</option>
                                    @endforeach
                                  </select>
                              </div>
                           </div>
                           <div class="form-group">
                              <label for="exampleInputEmail1" class="col-md-4 control-label">Comments</label> 
                              <div class="col-md-6">
                                 <textarea name="comment" rows="2" cols="20" id="comment" class="form-control" placeholder="comment here." style="height:150px;"></textarea><br>
                              </div>
                           </div>
                           <div class="form-group">
                              <div class="col-md-6 pull-right">
                                 <input type="submit" name="submit" value="Submit" id="submit" class="btn btn-info">
                              </div>
                           </div>
                        </form>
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
<script>
 jQuery(document).ready(function($) {
   $('#to_branch').multiselect({
      includeSelectAllOption: true,
      maxHeight: 200,
      buttonWidth: 200,
      //deselectAll:true
    });
    $('.multiselect-container').css('padding', '0px 12px');
    $('.multiselect-selected-text').css('float', 'left'); 
  });
</script>
@endsection