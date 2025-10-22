@extends('layouts.app')
@section('content')
    <div class="container-fluid">
        <div id="page-wrapper" class="page-wrapper-cls">
            <div id="page-inner">
                <div class="row">
                    <div class="col-md-12">
                        <div>
                            <div class="panel panel-default">
                                <div class="panel-heading"> Step 2 : Branch : Out Scan / Out for Pickup - Customer
                                </div>
                                <div class="panel-body">
                                    @if (Session::has('success'))
                                        @if (Session::get('success') != '')
                                            <div class="alert alert-info">
                                                <a class="close" data-dismiss="alert">�</a>
                                                <strong>Heads Up!</strong> {!! Session::get('success') !!}
                                            </div>
                                        @endif
                                    @endif
                                    <?php
                                    if (isset($todayConsignments)) {
                                        $todayseller_name = '';
                                        // echo "<pre>"; print_r($todayConsignments);die;
                                        foreach ($todayConsignments as $value) {
                                            $todayseller_name = $todayseller_name . $value->seller_name . "\n";
                                        }
                                    }
                                    ?>
                                    @if (Session::has('awb_not_found'))
                                        @if (Session::get('awb_not_found') != '')
                                            <div class="alert alert-danger">
                                                <a class="close" data-dismiss="alert">�</a>
                                                <strong>ERROR! Awb No not Found</strong> {!! Session::get('awb_not_found') !!}
                                            </div>
                                        @endif
                                    @endif

                                    @if (Session::has('curr_status_error'))
                                        @if (Session::get('curr_status_error') != '')
                                            <div class="alert alert-danger">
                                                <a class="close" data-dismiss="alert">�</a>
                                                <strong>ERROR! Current Status Should Out For Pickup</strong> {!! Session::get('curr_status_error') !!}
                                            </div>
                                        @endif
                                    @endif

                                    <form class="form-horizontal form-prevent-multiple-submits" role="form" method="POST"
                                        action="/customer-pickup">
                                        {{ csrf_field() }}
                                        <input type="hidden" name="action" value="show" />
                                        <div class="form-group">
                                            <label for="exampleInputEmail1" class="col-md-4 control-label">Waybill</label>
                                            <div class="col-md-6">
                                                <textarea name="awbs" rows="2" cols="20"
                                                    id="ctl00_ContentPlaceHolder1_txtwaybill" class="form-control"
                                                    required placeholder="Scan waybill and press submit button."
                                                    style="height:150px;"></textarea><br>
                                            </div>
                                            <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator1"
                                                style="color:Red;visibility:hidden;">Enter Waybill</span>
                                        </div>
                                        <div class="row col-md-12">
                                          <div class="row col-md-3 col-md-push-9"
                                              style="display: flex;justify-content: flex-end;margin-top: 30px;">
                                              <button type="submit" class="btn btn-primary button-prevent-multiple-submits">
                                                  Submit </button>
                                          </div>
                                      </div>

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
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

    <script>
        $.noConflict(); //Not to conflict with other scripts
        jQuery(document).ready(function($) {

            $('#checkAll').click(function() {
                $('input:checkbox').prop('checked', this.checked);
            });
        });
    </script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection
