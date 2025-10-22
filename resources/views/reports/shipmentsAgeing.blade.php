@extends('layouts.app')

@section('content')
    <div class="container-fluid">

        <div class="row">

            <div class="col-md-6 col-md-offset-3">

                <h4></h4>


                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Shipments Ageing Report</h3>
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
                                    <th style="width: 40%">Ageing Stages</th>
                                    <th>Count</th>
                                    <th class="text-center"><em class="fa fa-cog"></em></th>
                                </tr>
                            </thead>
                            <tbody>

                                <tr>
                                    <td>Soft Data > 12 hours</strong></td>
                                    <td>{{ $data['softDatas'] }}</td>
                                    <td class="text-center"><a
                                            href="shipments-ageing-report?type=softDatas&count={{ $data['softDatas'] }}&hours=12"><button
                                                type="button" class="btn btn-sm btn-primary btn-create">Details</button></a>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Picked Up > 4 hours</td>
                                    <td>{{ $data['pickedUps'] }}</td>
                                    <td class="text-center"><a
                                            href="shipments-ageing-report?type=pickedUps&count={{ $data['pickedUps'] }}&hours=4"><button
                                                type="button" class="btn btn-sm btn-primary btn-create">Details</button></a>
                                    </td>
                                </tr>
                                <tr>
                                    <td>In-Scan HUB > 6 hours</td>
                                    <td>{{ $data['inScans'] }}</td>
                                    <td class="text-center"><a
                                            href="shipments-ageing-report?type=inScans&count={{ $data['inScans'] }}&hours=6"><button
                                                type="button" class="btn btn-sm btn-primary btn-create">Details</button></a>
                                    </td>
                                </tr>
                                <tr>
                                    <td>In Transit > 4 hours</td>
                                    <td>{{ $data['inTransits'] }}</td>
                                    <td class="text-center"><a
                                            href="shipments-ageing-report?type=inTransits&count={{ $data['inTransits'] }}&hours=4"><button
                                                type="button" class="btn btn-sm btn-primary btn-create">Details</button></a>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Received At Branch > 2 hours</td>
                                    <td>{{ $data['recievedAtBranches'] }}</td>
                                    <td class="text-center"><a
                                            href="shipments-ageing-report?type=recievedAtBranches&count={{ $data['recievedAtBranches'] }}&hours=2"><button
                                                type="button" class="btn btn-sm btn-primary btn-create">Details</button></a>
                                    </td>
                                </tr>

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
