@extends('layouts.app')
@section('content')
<div class="container-fluid">

<div class="row"  id="search-results">
   <div class="col-md-8 col-md-offset-2">
      <p>&nbsp;</p>
      <div class="row">  
      <form method="GET" action="/disable-enable-staffs" >

<div class="row">
        <div class="col-md-4">
         <div class="form-group">
            <label for="to_branch" class="col-md-6 control-label">Sort By Branch:</label>
            <div class="col-md-6">
               <select id="to_branch" class="form-control" name="branch" autofocus>
                  <option value="" >None</option>
                  @foreach($branches as $branch)
                  <option value="{{ ucfirst($branch->username) }}" @if(isset($_GET['branch']) && ($_GET['branch'] == ucfirst($branch->username))) selected  @endif >{{ ucfirst($branch->username) }}</option>
                  @endforeach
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
        <div class="col-md-4">
            <h4 class="text-right">Total Records Found : {{ $employees->total() }} </h4>
          </div>
</div>
      </form>
      </div>      
      </p>
      <br />
      <div class="panel panel-default panel-table">
         <div class="panel-heading">
            <div class="row">
               <div class="col col-xs-12">
                  <h3 class="panel-title">List of Employees</h3>
                  
               </div>
            </div>
         </div>
         <div class="panel-body">
          <form method="POST" action="/disable-enable-staffs" >
            {{ csrf_field() }}
            <table class="table table-striped table-bordered table-list">
               <thead>
                  <tr>
                     <th>Employee Name</th>
                     <th>Designation</th>
                     <th>Branch</th>
                     <th>Is Active</th>
                  </tr>
               </thead>
               @forelse($employees as $employee)

               <tbody>
                  <tr>
                     <td>
                      @if($employee->enable == "yes") 
                        <strong>{{ $employee->name }}</strong>
                      @else
                        <span style="text-decoration: line-through"> {{ $employee->name }}</span>
                      @endif  
                     </td>
                     <td>
                      @if($employee->enable == "yes") 
                        <strong>{{ $employee->designation }}</strong>
                      @else
                        <span style="text-decoration: line-through"> {{ $employee->designation }}</span>
                      @endif  
                     </td>
                     <td>
                      @if($employee->enable == "yes") 
                        <strong>{{ $employee->branch }}</strong>
                      @else
                        <span style="text-decoration: line-through">{{ $employee->branch }}</span>
                      @endif
                     </td>
                     <td>
                       @if($employee->enable == "yes")
                        <input type="radio" name="{{$employee->id}}" value="yes" checked="checked"> Yes

                        <input type="radio" name="{{$employee->id}}" value="no"> No
                       @else
                        <input type="radio" name="{{$employee->id}}" value="yes"> Yes

                        <input type="radio" name="{{$employee->id}}" value="no" checked="checked"> No
                       @endif

                     </td>
                     
                  </tr>
               </tbody>
               @empty
               No Employees.
               @endforelse
            </table>
            <div class="row">
              @if(Session::has('success'))
                  <div class="alert alert-success">
                      <em>{!! Session('success') !!}</em>
                  </div>
              @endif
                    <div class="form-group">
                      <div class="col-md-1 col-md-offset-10">
                        <input type="submit" name="submit" value="Update" class="btn btn-info ">
                      </div>
                    </div>
                </div>
          </form>

           
         </div>
         <div class="panel-footer">
            <div class="row">
               &nbsp;
            </div>
         </div>
      </div>
   </div>
</div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
@endsection