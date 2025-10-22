@extends('layouts.app')

@section('content')
    <div class="container-fluid">

        <div class="row">

            <div class="col-md-6 col-md-offset-3">

                <h4 class="text-center">{{ $type }} > {{ $hours }} Hours</h4>


                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-4">
                                <h3 class="panel-title" style="float:left; margin-top:5px;font-weight:bold">Branchwise
                                    Ageing </h3>

                            </div>
                            <div class="col col-xs-4">

                                <span style="float:right; margin-top:5px;font-weight:bold">Total Count -
                                    {{ $count }}</span>
                            </div>
                            <div class="col col-xs-4">
                                <span style="float:right"><a
                                        href="/shipments-ageing-report/Export?type={{ $type }}"><button
                                            type="button"
                                            class="btn btn-sm btn-primary btn-create">Export</button></a></span>
                            </div>
                            <!--
                                                                                                                              <div class="col col-xs-6 text-right">
                                                                                                                                <a href="/bagging/create"><button type="button" class="btn btn-sm btn-primary btn-create">Add New</button></a>
                                                                                                                              </div>
                                                                                                                              -->


                        </div>
                    </div>
                    <div class="panel-body">


                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th style="width: 2%">S.No.</th>
                                    <th style="width: 50%">Branch Name</th>
                                    <th>Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = 1; ?>
                                @foreach ($datas as $data)
                                    <tr>
                                        <td>{{ $i }}</td>
                                        <td>{{ $data->branch }}</td>
                                        <td>{{ $data->count }}</td>
                                    </tr>
                                    <?php $i++; ?>
                                @endforeach
                            </tbody>


                        </table>


                    </div>
                    <div class="panel-footer">

                        <div class="row">


                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
@endsection
