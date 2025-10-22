@extends('layouts.app')

@section('content')
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading">

                        Bag Details

                    </div>

                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-8 col-md-offset-2">
                                <strong>Bag Code :</strong> {{ $bag->bag_code }}
                            </div>

                            <div class="col-md-8 col-md-offset-2">
                                <strong>Bag Transit Status :</strong>
                                @if ($bag->is_transited == 0)
                                    Pending To Transit
                                @else
                                    In Transit To HUB
                                @endif
                            </div>

                            @if ($bag->is_transited == 1)
                                <div class="col-md-8 col-md-offset-2">
                                    <strong>Bag Verification Status :</strong>
                                    @if ($bag->is_verified == 0)
                                        Pending To Verify
                                    @else
                                        Bag Verified At HUB
                                    @endif
                                </div>
                            @endif

                            <div class="col-md-8 col-md-offset-2">
                                <strong>From Branch :</strong> {{ $bag->created_by }}
                            </div>

                            <div class="col-md-8 col-md-offset-2">
                                <strong>To Hub :</strong> {{ $bag->hub }}
                            </div>
                            <div class="col-md-8 col-md-offset-2">
                                <strong>Cd Number :</strong> {{ $bag->cd_number }}
                            </div>
                            <div class="col-md-8 col-md-offset-2">
                                <strong>Co-Loader :</strong> {{ $bag->co_loader_name }}
                            </div>

                            <div class="col-md-8 col-md-offset-2">
                                <strong>Transit-Mode :</strong> {{ $bag->trans_type }}
                            </div>

                            <div class="col-md-8 col-md-offset-2">
                                <strong>Consignments :</strong>
                                <?php $awbs = json_decode($bag->awbs, true); ?>
                                @foreach ($awbs as $awb)
                                    {{ $awb['awb'] }}
                                @endforeach
                            </div>
                        </div>

                        <hr>

                    </div>



                </div>
            </div>
        </div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection
