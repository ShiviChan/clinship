@extends('layouts.app')

@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row" style="margin:20px 0">

        </div>
        <div class="row">
            <form method="GET" action="/home">

                <div class="row">
                    <div class="col-md-3">
                        <fieldset>
                            <div class="control-group">
                                <div class="controls">
                                    <label for="date_from" class="col-md-5 control-label">From:</label>
                                    <div class="col-md-7 xdisplay_inputx form-group has-feedback">
                                        <input type="text" name="date_from"
                                            class="form-control has-feedback-left" id="single_cal1"
                                            placeholder="First Name" aria-describedby="inputSuccess2Status">
                                        <span class="fa fa-calendar-o form-control-feedback left"
                                            aria-hidden="true"></span>
                                        <span id="inputSuccess2Status" class="sr-only">(success)</span>
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                    </div>

                    <div class="col-md-3">
                        <fieldset>
                            <div class="control-group">
                                <div class="controls">
                                    <label for="date_to" class="col-md-5 control-label">To:</label>
                                    <div class="col-md-7 xdisplay_inputx form-group has-feedback">
                                        <input type="text" name="date_to" class="form-control has-feedback-left"
                                            id="single_cal3" placeholder="First Name"
                                            aria-describedby="inputSuccess2Status3">
                                        <span class="fa fa-calendar-o form-control-feedback left"
                                            aria-hidden="true"></span>
                                        <span id="inputSuccess2Status3" class="sr-only">(success)</span>
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                    </div>
                    <div class="col-md-3">

                        <div class="form-group">
                            <label for="to_branch" class="col-md-3 control-label">Branch:</label>
                            <div class="col-md-8">
                                <select id="to_branch" class="form-control" name="branch" autofocus>
                                    <option value="">None</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ ucfirst($branch->username) }}"
                                            @if (isset($_GET['branch']) && $_GET['branch'] == ucfirst($branch->username)) selected @endif>
                                            {{ ucfirst($branch->username) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>



                </div>
                <div class="row" style="margin-top:30px;">
                    <div class="col-md-2 col-md-offset-11">
                        <div class="form-group">
                            <div class="col-md-1">
                                <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
                            </div>
                        </div>
                    </div>
                </div>

            </form>
        </div>



        <div class="row" style="margin-top:50px">

            <!--  Script for Mandate OFD-->
            <script type="text/javascript">
                $(function() {
            $("#single_cal1").daterangepicker({
                singleDatePicker: true,
                showDropdowns: true,
                startDate: new Date(),
                minYear: 1901,
                maxYear: parseInt(moment().format('YYYY'), 10),
                locale: {
                    format: 'YYYY-MM-DD'
                }
            });

            $("#single_cal3").daterangepicker({
                singleDatePicker: true,
                showDropdowns: true,
                startDate: new Date(),
                minYear: 1901,
                maxYear: parseInt(moment().format('YYYY'), 10),
                locale: {
                    format: 'YYYY-MM-DD'
                }
            });
        });
                google.charts.load('current', {
                    'packages': ['corechart']
                });

                // Set a callback to run when the Google Visualization API is loaded.
                google.setOnLoadCallback(mandateOfdAnalysis);

                function mandateOfdAnalysis() {
                    var data = new google.visualization.DataTable();
                    data.addColumn('string', 'Topping');
                    data.addColumn('number', 'Slices');
                    data.addRows([
                        ['Mandate Clear', <?php echo $mandateDelivered; ?>],
                        ['Mandate Pending', <?php echo $mandatePending; ?>], // Undelivered
                    ]);

                    var options = {
                        'title': 'Mandate OFD  - <?php echo $mandatePending + $mandateDelivered; ?> ',
                        'width': 570,
                        'height': 500,
                        'colors': ['#29AF31', '#F5522B'],
                        pieHole: 0.4,
                        pieSliceTextStyle: {
                            color: 'white',
                            bold: true
                        },
                        chartArea: {
                            left: 10,
                            right: 10,
                            top: 50,
                            width: '100%',
                            height: '70%'
                        },
                        legend: {
                            position: 'bottom'
                        },
                        'pieSliceText': 'value'
                    };

                    var chart = new google.visualization.PieChart(document.getElementById('chart_div_mandateOfd'));
                    chart.draw(data, options);

                    google.visualization.events.addListener(chart, 'select', selectHandler);

                    var label1 = data.pieSliceText('label');

                    function selectHandler() {
                        var selection = chart.getSelection();
                        if (selection.length) {
                            var pieSliceLabel = data.getValue(selection[0].row, 0);
                            window.location.href = '/home/exportExcel?branch=<?php if (isset($_GET['branch'])) {
                                echo $_GET['branch'];
                            } ?>&type=' + pieSliceLabel;
                            //window.location.href = '/home/exportExcel?type=' + pieSliceLabel;
                        }
                    }

                }
            </script>
            <!--  Script for Mandate OFD End-->

            <script type="text/javascript">
                // Load the Visualization API and the piechart package.
                google.charts.load('current', {
                    'packages': ['corechart']
                });

                // Set a callback to run when the Google Visualization API is loaded.
                google.setOnLoadCallback(ofdReport);
                google.setOnLoadCallback(deliveryAttempt);
                google.setOnLoadCallback(codReports);
                // Callback that creates and populates a data table,
                // instantiates the pie chart, passes in the data and
                // draws it.
                function ofdReport() {

                    // Create the data table.
                    var data = new google.visualization.DataTable();
                    data.addColumn('string', 'Topping');
                    data.addColumn('number', 'Slices');
                    data.addRows([
                        ['Delivered', <?php echo $delivered; ?>],
                        ['Undelivered', <?php echo $undelivered; ?>],
                        ['On Route', <?php echo $ofd; ?>],
                    ]);

                    // Set chart options
                    var options = {
                        'title': 'OFD Report ( Total OFD - <?php echo $ofd + $delivered + $undelivered; ?> )',
                        'width': 570,
                        'height': 500,
                        'colors': ['#29AF31', '#F5522B', '#3366CC'],
                        pieHole: 0.4,
                        pieSliceTextStyle: {
                            color: 'white',
                            bold: true
                        },
                        chartArea: {
                            left: 10,
                            right: 10,
                            top: 50,
                            width: '100%',
                            height: '70%'
                        },
                        legend: {
                            position: 'bottom'
                        },
                        'pieSliceText': 'value'
                    };

                    // Instantiate and draw our chart, passing in some options.
                    var chart = new google.visualization.PieChart(document.getElementById('chart_div_ofdReport'));
                    chart.draw(data, options);

                    google.visualization.events.addListener(chart, 'select', selectHandler);

                    var label1 = data.pieSliceText('label');

                    // The selection handler.
                    // Loop through all items in the selection and concatenate
                    // a single message from all of them.
                    function selectHandler() {
                        var selection = chart.getSelection();
                        if (selection.length) {
                            var pieSliceLabel = data.getValue(selection[0].row, 0);
                            window.location.href =
                                '/home/exportExcel?date_from=<?php if (isset($_GET['date_from'])) {
                                    echo $_GET['date_from'];
                                } ?>&date_to=<?php if (isset($_GET['date_to'])) {
                                    echo $_GET['date_to'];
                                } ?>&branch=<?php if (isset($_GET['branch'])) {
                                    echo $_GET['branch'];
                                } ?>&customer_name=<?php if (isset($_GET['customer_name'])) {
                                    echo $_GET['customer_name'];
                                } ?>&type=' +
                                pieSliceLabel;
                        }
                    }

                }


                function deliveryAttempt() {

                    var data = new google.visualization.DataTable();
                    data.addColumn('string', 'Topping');
                    data.addColumn('number', 'Slices');
                    data.addRows([
                        ['First Attempt', <?php echo $firstAttempt; ?>],
                        ['Re-Attempt', <?php echo $moreAttempt; ?>],
                    ]);

                    var options = {
                        'title': 'Delivery Attempt ( Total Delivered - <?php echo $firstAttempt + $moreAttempt; ?> )',
                        'width': 570,
                        'height': 500,
                        'colors': ['#4C7FE5', '#F5522B'],
                        pieHole: 0.4,
                        pieSliceTextStyle: {
                            color: 'white',
                            bold: true
                        },
                        chartArea: {
                            left: 10,
                            right: 10,
                            top: 50,
                            width: '100%',
                            height: '70%'
                        },
                        legend: {
                            position: 'bottom'
                        },
                        'pieSliceText': 'value'
                    };

                    var chart = new google.visualization.PieChart(document.getElementById('chart_div_deliveryAttempt'));
                    chart.draw(data, options);

                    google.visualization.events.addListener(chart, 'select', selectHandler);

                    var label1 = data.pieSliceText('label');

                    function selectHandler() {
                        var selection = chart.getSelection();
                        if (selection.length) {
                            var pieSliceLabel = data.getValue(selection[0].row, 0);
                            //window.location.href = 'http://www.google.com/search?q=' + pieSliceLabel;
                        }

                    }

                }
            </script>
            <!-- /.row -->
            <div class="col-lg-6 col-md-6" style="border-right:1px dotted #333">
                <div id="chart_div_mandateOfd"></div>
            </div>
            <div class="col-lg-6 col-md-6" style="border-right:1px dotted #333">
                <div id="chart_div_ofdReport"></div>
            </div>
            <div class="col-sm-12" style="height:10px; border-bottom:1px dotted #333"> </div>

            <div class="col-lg-6 col-md-6" style="border-right:1px dotted #333">
                <div id="chart_div_deliveryAttempt"></div>
            </div>


            <!-- /.col-lg-4 -->
        </div>

        <div class="row" style="margin-bottom: 100px">
            <div class="col-sm-12" style="height:10px; border-bottom:1px dotted #333;"></div>
        </div>

    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>


    <script>
        $.noConflict(); //Not to conflict with other scripts
        jQuery(document).ready(function($) {


            var getUrlParameter = function getUrlParameter(sParam) {
                var sPageURL = decodeURIComponent(window.location.search.substring(1)),
                    sURLVariables = sPageURL.split('&'),
                    sParameterName,
                    i;

                for (i = 0; i < sURLVariables.length; i++) {
                    sParameterName = sURLVariables[i].split('=');

                    if (sParameterName[0] === sParam) {
                        return sParameterName[1] === undefined ? true : sParameterName[1];
                    }
                }
            };

            if (getUrlParameter('date_from')) {
                var date_from = getUrlParameter('date_from');

            } else {
                var date_from = new Date();
            }

            if (getUrlParameter('date_to')) {
                var date_to = getUrlParameter('date_to');

            } else {
                var date_to = new Date();
            }


            $("#datepicker_from").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
            }).datepicker("setDate", date_from);

            $("#datepicker_to").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
            }).datepicker("setDate", date_to);


        });
    </script>
@endsection
