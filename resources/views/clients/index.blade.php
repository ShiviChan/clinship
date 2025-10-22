@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid">
        <div class="row" style="margin-top: 140px">
            <div class="col-md-10 col-md-offset-1">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <h5 class="col-md-12 control-label">Total Records Found :
                                <strong>{{ $clients->total() }}</strong>
                            </h5>
                        </div>
                    </div>
                </div>
                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row" style="padding-top:15px">
                            <div class="col col-xs-6">
                                <h2 class="panel-title">Manage Clients</h2>
                            </div>
                            <div class="col col-xs-6 text-right">

                                <a href="/clients/create" target="_blank"><button type="button"
                                        class="btn btn-sm btn-primary btn-create">Add New</button></a>

                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th>S. No.</th>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email ID</th>
                                    <th>Bank Name</th>
                                    <th>Bank AC Number</th>
                                    <th>IFSC Code</th>
                                    <th>Active</th>
                                    <th>Added On</th>
                                    <th><em class="fa fa-cog"></em></th>
                                </tr>
                            </thead>

                            @forelse($clients as $client)
                                <tbody>
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $client->name }}</td>
                                        <td>{{ $client->username }}</td>
                                        <td>{{ $client->email }}</td>
                                        <td>{{ $client->bank }}</td>
                                        <td>{{ $client->account }}</td>
                                        <td>{{ $client->ifsc }}</td>
                                        <td>
                                            @if ($client->is_active == '0')
                                                <span style="font-weight: bold; color:red">No</span>
                                            @else
                                                <span style="font-weight: bold; color:green">Yes</span>
                                            @endif
                                        </td>
                                        <td>{{ $client->created_at->format('Y-m-d') }}</td>
                                        <td align="center" style="width: 150px" style="white-space:nowrap">
                                            <a class="btn btn-default" href="/clients/{{ $client->id }}/edit"><em
                                                    class="fa fa-pencil"></em></a>

                                            <form action="/clients/{{ $client->id }}" method="POST" class="pull-right"
                                                onsubmit="return confirm('Are you sure you want to delete?')">
                                                {{ csrf_field() }} {{ method_field('DELETE') }}<button type="submit"
                                                    class="btn btn-danger"><em class="fa fa-trash"></em></button></form>

                                        </td>
                                    </tr>
                                </tbody>

                            @empty
                                <tbody>
                                    <tr>
                                        <td colspan="9">No Clients.</td>
                                    </tr>
                                </tbody>
                            @endforelse
                        </table>

                    </div>
                    <div class="panel-footer">
                        <div class="row">
                            <div class="col col-xs-4">Page {{ $clients->currentPage() }} of
                                {{ $clients->lastPage() }}
                            </div>
                            <div class="col col-xs-8 pull-right">
                                <ul class="pagination hidden-xs pull-right">
                                    {{ $clients->appends(request()->input())->links() }}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>-->
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
@endsection
