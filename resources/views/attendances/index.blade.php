@extends('layouts.app')

@section('content')

<div class="container-fluid">
    <div class="row">
            <div style="float:left; margin-left:200px; margin-top:20px"><strong>Total Employees :</strong> {{ $employees->total() }}</div>
            <div style="float:right; margin-right:200px; margin-top:20px"><strong>Date :</strong> {{ Carbon\Carbon::now()->format('d-M-Y') }} </div>
        <div class="col-md-10 col-md-offset-1">

            
            <div class="panel panel-default panel-table">
              <div class="panel-heading">
                <div class="row">
                  <div class="col col-xs-6 col-xs-offset-5">
                    <h4>{{ ucfirst(Auth::user()->branch) }} Employees</h4>
                  </div>
                </div>
              </div>
              <div class="panel-body">
                    @if ($message = Session::get('success'))
                        <div class="alert alert-success" role="alert">
                            {{ Session::get('success') }}
                        </div>
                    @endif
    
                    @if ($message = Session::get('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ Session::get('error') }}
                        </div>
                    @endif

              
              <form method="POST" class="form-prevent-multiple-submits" action="/attendances" >
              {{ csrf_field() }}
                    <table class="table table-striped table-bordered table-list">
                      <thead>
                        <tr>
                        	<th>S. No.</th>
                            <th>Employee Name</th>
                            <th>EMP ID</th>
                            <th>Designation</th>
                            <th colspan="2" style="text-align:center;">Attendance</th>
                     		<th>Remarks</th>  
                        </tr> 
                      </thead>
					<?php $i=1; ?>
                @forelse($employees as $employee)
                      <tbody>  
                              <tr>
                              	<td>{{ $i }}</td>
                                <td>{{ $employee->name }}</td>
                                <td>{{ $employee->emp_id }}</td>
                                <td>{{ $employee->designation }}</td>  
                                <td>
                                    <div class="radio">
                                      <label><input type="radio" value="Present" <?php if($status) echo "disabled='disabled'"; ?> onclick="removeRequired(this)" name="attendance[<?php echo $employee->id; ?>]" required >Present</label>
                                    </div> 
								</td>
                                <td>
                                    <div class="radio">
                                      <label><input type="radio" value="Absent" <?php if($status) echo "disabled='disabled'"; ?> onclick="addRequired(this)" name="attendance[<?php echo $employee->id; ?>]" required >Absent</label>
                                    </div> 
								</td>  
                                <td>
                                    <div class="form-group">
                                      <textarea class="form-control" rows="1" value="{{ old('remarks[<?php echo $employee->id; ?>]') }}" name="remarks[<?php echo $employee->id; ?>]" <?php if($status) echo "disabled='disabled'"; ?> ></textarea>
                                    </div> 
								</td>                            
                              </tr>

                      </tbody>
                      <?php $i = $i+1; ?>
                @empty
                    No Employee Found.
                @endforelse
                    </table>
                  <div class="form-group pull-right">
                       <button type="submit" class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits" <?php if($status) echo "disabled='disabled'"; ?> > Submit </button>
                  </div>
                </form>
              </div>
              <div class="panel-footer">
                
              </div>
            </div>

    </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
	<script>
    $.noConflict();
        var timer;
        function addRequired(a) {
            timer = setTimeout(function() { 
                  $(a).parent().parent().parent().next('td').find('.form-control').prop("required", true);
            }, 500);
        }
        
        function removeRequired(a) {
            timer = setTimeout(function() { 
                  $(a).parent().parent().parent().next('td').next('td').find('.form-control').prop("required", false);
            }, 500);
        }
    </script>
<?php if($status){ ?>
	<script>
    	alert("Attendances have been marked for today.");
    </script>
<?php } ?>
@endsection
