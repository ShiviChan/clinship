

        <div class="col-md-11 col-md-offset-1">



            <h4>Toatal Records Found : {{ $consignments->total() }} </h4>



            <div class="panel panel-default panel-table">

              <div class="panel-heading">

                <div class="row">

                  <div class="col col-xs-6">

                    <h3 class="panel-title">Consignments</h3>

                  </div>

                  <div class="col col-xs-6 text-right">

                    <a href="/consignments/create"><button type="button" class="btn btn-sm btn-primary btn-create">Add New</button></a>


                  </div>







                </div>

              </div>

              <div class="panel-body">

                



                    <table class="table table-striped table-bordered table-list">

                      <thead>

                        <tr>

                            <th><em class="fa fa-cog"></em></th>

                            <!--<th class="hidden-xs">ID</th>-->

                            <th>Data Received Date</th>
                            <th>AWB</th>
                            <th>Client Name</th>
                            <th>Payment Type</th>  
                            <th>Amount</th>
                     		<th>Delivery Boy</th>
                            <th>Pincode</th>  
                            <th>Last Updated BY</th>     
                            <th>Last Updated AT</th>
                            <th>Current Status</th>
                            <th>Branch</th> 
                            <th>Attempts</th>                                                                                                                                               

                        </tr> 

                      </thead>

                <!--<?php $action = false; $rto_count = 0; $i=0; ?>-->

                @forelse($consignments as $consignment)

                      <!--

                      <?php if(empty($consignment->rto_reason)) $action=true; else {$rto_count = $rto_count+1 ;} ?>

                      -->

                      <tbody>  

                              <tr>

                                <td align="center">

                                  <a target="_blank" class="btn btn-default" href="/consignments/{{ $consignment->id }}" ><em class="fa fa-eye"></em></a>                                  
                                @if(Auth::user()->username=='Test-Hub')
                                  <a class="btn btn-default" href="/consignments/{{ $consignment->id }}/edit" ><em class="fa fa-pencil"></em></a>
                                  @endif
								@if(Auth::user()->branch === 'Dwarka-Hub' or Auth::user()->branch === 'faraz-hub' or Auth::user()->branch === 'Master-Hub' or Auth::user()->branch === 'Dahisar-Hub' or Auth::user()->branch === 'Hyderabad-Hub' or Auth::user()->branch === 'RT-Nagar-Hub' or Auth::user()->branch === 'Patna-Hub' or Auth::user()->branch === 'Guwahati-Hub' or Auth::user()->branch === 'Kolkata-Hub' or Auth::user()->branch === 'Pune-Hub' or Auth::user()->branch === 'Thane-Hub' or Auth::user()->branch === 'Andheri-Hub' or Auth::user()->branch === 'Kanpur-Hub' or Auth::user()->branch === 'Agra-Hub' or Auth::user()->branch === 'Aligarh-Hub' or Auth::user()->branch === 'Bareilly-Hub' or Auth::user()->branch === 'Mathura-Hub' or Auth::user()->branch === 'Ludhiana-Hub' or Auth::user()->branch === 'Jaipur-Hub' or Auth::user()->branch === 'Dehradun-Hub' or Auth::user()->branch === 'Varanasi-Hub' or Auth::user()->branch === 'Jalandhar-Hub' or Auth::user()->branch === 'Gorakhpur-Hub' or Auth::user()->branch === 'Lucknow-Hub' or Auth::user()->branch === 'Udaipur-Hub' or Auth::user()->branch === 'Ranchi-Hub' or Auth::user()->branch === 'Ahmedabad-Hub')
                                  	<?php if($consignment->is_locked == 1){ ?>
									<form action="/consignments/unlock/{{ $consignment->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to unlock this consignment for OFD?')" >{{ csrf_field() }} <button type="submit" class="btn btn-danger"><em class="fa fa-lock" ></em></button></form>
									<?php } ?>
								@endif	
@if(Auth::user()->username === 'faraz-hub')
                        <form action="/consignments/{{ $consignment->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to delete?')" >{{ csrf_field() }} {{ method_field('DELETE') }}<button type="submit" class="btn btn-danger"><em class="fa fa-trash" ></em></button></form>
                     
@endif
                                  <!--<form action="/consignments/{{ $consignment->id }}" method="POST" class="pull-right" onsubmit="return confirm('Are you sure you want to delete?')" >{{ csrf_field() }} {{ method_field('DELETE') }}<button type="submit" class="btn btn-danger"><em class="fa fa-trash" ></em></button></form>-->

                                </td>

                                <!--<td class="hidden-xs">{{ $consignment->id }}</td>-->

                                <td>{{ $consignment->created_at->format('Y-m-d g:i A') }}</td>
                                <td>{{ $consignment->awb }}</td>
                                <td>{{ $consignment->customer_name }}</td> 
                                <td>{{ $consignment->payment_mode }}</td>
                           			<td>
                                   @if(strtoupper($consignment->payment_mode)=="COD")
                                      {{ $consignment->collectable_value }}
                                   @else
                                      {{ 0 }}
                                   @endif
                                </td>                 
                          			<td>
                                   @if($consignment->drs)
                                      {{ $consignment->drs->delivery_boy }}
                                   @endif   
                                </td> 
                                <td>{{ $consignment->pincode }}</td>  
                                <td>{{ $consignment->last_updated_by }}</td>                            
                                <td>{{ $consignment->updated_at->format('Y-m-d g:i A') }}</td>                            
                                <td>{{ $consignment->current_status }}</td>
                                <td>{{ $consignment->branch }}</td>
                                <td>{{ $consignment->no_of_attempts }}</td>                                                                                            

                              </tr>



                      </tbody>

                      <?php $i = $i+1; ?>

                @empty

                    No Consignments.



                @endforelse



                    </table>

                <!--<?php echo "RTO Found : " . $rto_count; ?>-->



              

              </div>

              <div class="panel-footer">



                <div class="row">

                  

                  <div class="col col-xs-4">Page {{ $consignments->currentPage() }} of {{ $consignments->lastPage()  }}

                  </div>

                  <div class="col col-xs-8 pull-right">

                    <ul class="pagination hidden-xs pull-right">



                       {{ $consignments->appends(request()->input())->links() }} 



                    </ul>



                  </div>

                </div>

              </div>

            </div>

            </div>