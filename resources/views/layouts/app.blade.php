<!DOCTYPE html>
<html lang="{{ config('app.locale') }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <link href="/css/bootstrap.min.css" rel="stylesheet">

    <link href="/fonts/css/font-awesome.min.css" rel="stylesheet">
    <link href="/css/animate.min.css" rel="stylesheet">
    <link href="/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">

    <!--[if lt IE 9]>
<script src="../assets/js/ie8-responsive-file-warning.js"></script>
<![endif]-->

    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
<![endif]-->
    <!-- Bootstrap -->
    <link href="/vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="/vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
    <!-- NProgress -->
    <link href="/vendors/nprogress/nprogress.css" rel="stylesheet">
    <!-- iCheck -->
    <link href="/vendors/iCheck/skins/flat/green.css" rel="stylesheet">

    <!-- bootstrap-progressbar -->
    <link href="/vendors/bootstrap-progressbar/css/bootstrap-progressbar-3.3.4.min.css" rel="stylesheet">
    <!-- JQVMap -->
    <link href="/vendors/jqvmap/dist/jqvmap.min.css" rel="stylesheet" />
    <!-- bootstrap-daterangepicker -->
    <link href="/vendors/bootstrap-daterangepicker/daterangepicker.css" rel="stylesheet">

    <!-- Custom Theme Style -->
    <link href="/build/css/custom.min.css" rel="stylesheet">

    <!-- Scripts -->
    <script defer>
        window.Laravel = {
            !!json_encode([
                'csrfToken' => csrf_token(),
            ]) !!
        };
    </script>
    <style>
        /* Sticky Header */
        .header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            /* background-color: #333; */
            color: #fff;
            /* padding: 10px; */
            text-align: center;
            z-index: 1;
        }

        /* Sticky Sidebar */
        .sidebar {
            position: fixed;
            top: 106px;
            /* adjust to match the height of the header */
            left: 0;
            /* width: 200px; */
            /* background-color: #444; */
            /* color: #fff;
            padding: 10px; */
            z-index: 1;
        }

        /* Main Content */
        .main-content {
            margin-left: 175px;
            /* adjust to match the width of the sidebar */
            padding: 20px;
        }

        /* Make the header and sidebar sticky */
        .sticky {
            position: fixed;
        }
    </style>


</head>

<body class="nav-md">
    <div class="container body">
        <div class="main_container">
            <div class="col-md-3 left_col">
                <div class="left_col scroll-view">
                    <div class="navbar nav_title" style="position: fixed;">
                        <a class="navbar-brand" href="{{ url('/') }}"
                            style="position:absolute; padding: 0 !important; top:0; left:0">
                            <!--  {{ config('app.name', 'Laravel') }} -->
                            <img src="{{ URL::asset('/image/logo.png') }}" width="173" height="100"
                                style="background: #fff" />
                        </a>
                    </div>

                    <div class="clearfix"></div>

                    <br />

                    <!-- sidebar menu -->
                    <div id="sidebar-menu" class="main_menu_side hidden-print main_menu sidebar sticky">
                        <div class="menu_section">
                            <ul class="nav side-menu" style="margin-left: -3px">
                                <li><a href="/3pl-dashboard"><i class="fa fa-home"></i> Home </a></li>
                                <li><a><i class="fa fa-truck"></i> Operations <span
                                            class="fa fa-chevron-down"></span></a>
                                    <ul class="nav child_menu">
                                        <li><a href="/3pl-dashboard">Dashboard</a>
                                        <li><a> Create Orders <span class="fa fa-chevron-down"></span></a>
                                            <ul class="nav child_menu" style="margin-left:-24px">
                                                <li><a href="/upload-excel/bulk">Bulk</a>
                                                </li>
                                                <li><a href="/orders/create">Single</a>
                                                </li>
                                                {{-- <li><a href="/create-walkin-order">Walk In Single</a>
                                                </li> --}}
                                            </ul>
                                        </li>
                                        <li><a href="/upload-excel/weight">Weight Upload</a></li>
                                        <li><a href="/orders">Reports</a></li>
                                        <li><a> Order Assignment <span class="fa fa-chevron-down"></span></a>
                                            <ul class="nav child_menu" style="margin-left:-24px">
                                                <li><a href="/assign-delivery-partner">Assign To Others</a></li>
                                                <li><a href="/assign-delivery-partner-nimbus">Assign To Nimbus</a></li>
                                                <li><a href="/assign-delivery-partner-shipway">Assign To Shipway</a>
                                                </li>
                                            </ul>
                                        </li>
                                        <li><a href="/tracing/order">Track Order</a>
                                        </li>
                                        <li><a href="/print-label">Print Label</a>
                                        </li>

                                        <li><a href="/list-booked">Show Order States</a></li>
                                        <li><a href="/list-manifest">Manifest</a></li>
                                        @if (Auth::check() && Auth::user()->username == 'Dwarka-Hub')
                                            <li><a href="/order-status-update">Status Update</a></li>
                                        @endif
                                </li>
                                @if (Auth::check() && Auth::user()->username == 'Dwarka-Hub')
                                    <li><a> COD Remit <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu" style="margin-left:-24px">
                                            <li><a href="/cod-remit">Create Remittance</a></li>
                                            <li><a href="/list-cod-remit">List Remittance</a></li>
                                            <li><a href="/list-pending-cod-remit">Pending Remittance</a></li>
                                            <li><a href="/show-bank-details">Edit Bank Details</a></li>
                                        </ul>
                                    </li>

                                    <li><a> Settings <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu" style="margin-left:-24px">
                                            <li><a href="/clients">Manage Clients</a></li>
                                            <li><a href="/warehouse">List Warehouse</a></li>
                                            <li><a href="/courier-priority">Couriers</a></li>
                                            <li><a href="/label-config">Label Config</a></li>
                                        </ul>
                                    </li>
                                @endif
                                </li>
                            </ul>
                            </li>
                            <li><a><i class="fa fa-sitemap"></i> Own Distribution <span
                                        class="fa fa-chevron-down"></span></a>
                                <ul class="nav child_menu">
                                    <li><a href="/home">Dashboard</a></li>
                                    {{-- <li><a>{{ 'System' }} <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu">
                                            @if (Auth::user()->branch == 'Test-Hub' or Auth::user()->branch == 'Master-Hub')
                                                <li class="sub_menu"><a href="/api/importExport">Import API</a></li>
                                                <li><a href="/shipment/history">Shipment History</a></li>
                                                <li><a href="/rto/upload">RTO Upload</a></li>
                                            @endif
                                        </ul>
                                    </li> --}}
                                    <li><a href="/consignments">Shipments</a></li>
                                    <li><a>{{ 'Baggings' }} <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu" style="margin-left:-24px">
                                            <li><a>{{ 'Hub To Hub' }} <span class="fa fa-chevron-down"></span></a>
                                                <ul class="nav child_menu" style="margin-left:-24px">
                                                    <li><a href="/bagging-in">Inbounds</a></li>
                                                    <li><a href="/bagging-out">Outbounds</a></li>
                                                </ul>
                                            </li>
                                            <li><a>{{ 'Hub To Branch' }} <span class="fa fa-chevron-down"></span></a>
                                                <ul class="nav child_menu" style="margin-left:-24px">
                                                    <li><a href="/bagging">Outbounds</a></li>
                                                </ul>
                                            </li>
                                        </ul>
                                    </li>
                                    <li><a>{{ 'Operations' }} <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu" style="margin-left:-24px">
                                            <li><a href="/forword_pickup">Out for Pickup</a></li>
                                            <li><a href="/consignment-verify">In Scan - HUB</a></li>
                                            <li><a href="/bagging/create">Create Bagging</a></li>
                                            <li><a>{{ 'Transit Bags' }} <span class="fa fa-chevron-down"></span></a>
                                                <ul class="nav child_menu" style="margin-left:-24px">
                                                    <li><a href="/bagging">HUB To Branch</a></li>
                                                    <li><a href="/bagging-hub">HUB To HUB</a></li>
                                                </ul>
                                            </li>
                                            <li><a href="/misroute">Misroute Receive</a></li>
                                            <li><a href="/priority">Mark OR Remove Priority</a></li>
                                            @if (Auth::user()->username == 'Master-Hub' || Auth::user()->username == 'Dwarka-Hub')
                                                <li><a href="/unlock">Shipment Unlock</a></li>
                                            @endif
                                        </ul>
                                    </li>
                                    <li><a>{{ 'RTO' }} <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu" style="margin-left:-24px">
                                            <li><a href="/rto-bagging">RTO Bag Verify </a></li>
                                            <li><a href="/rto-bagging/receive">RTO In Scan </a></li>
                                            <li><a href="/rto-bagging/create-bag-show">RTO Create Bag </a></li>
                                            <li><a href="/rto-bagging/bag-transit">RTO Bag Transit</a></li>
                                            <li><a href="/pod/create"> RTO Create POD</a></li>
                                            <li><a href="/out-scan-pod"> RTO Out Scan</a></li>
                                            <li><a href="/podsheets">POD Sheets</a></li>
                                            <li><a href="/rto/final-status">RTO Final Status</a></li>
                                        </ul>
                                    </li>
                                    <li><a>{{ 'Track & Trace' }} <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu" style="margin-left:-24px">
                                            <li><a href="/tracking/consignment">Consignment Tracking</a></li>
                                            <li><a href="/pickup-tracking/consignment">Pickup Tracking</a></li>
                                            <li><a href="/last-scan">Last Scan Tracking</a></li>
                                            <li><a href="/shipment_info">Get Shipment Info</a></li>
                                            <li><a href="/get_shipment_history">Undelivered History</a></li>
                                        </ul>
                                    </li>
                                    {{-- <li><a> Station Management <span class="fa fa-chevron-down"></span></a>
                                        <ul class="nav child_menu">
                                            <li><a href="/manage-hubs">Manage HUBs</a></li>
                                            <li><a href="/manage-branches">Manage Branches</a></li>
                                        </ul>
                                    </li> --}}
                                </ul>
                            </li>
                            </ul>
                        </div>

                    </div>
                    <!-- /sidebar menu -->

                    <!-- /menu footer buttons -->
                    <div class="sidebar-footer hidden-small">

                        <a data-toggle="tooltip" data-placement="top" title="Logout" href="{{ route('logout') }}"
                            onclick="event.preventDefault();
                                                               document.getElementById('logout-form').submit();"
                            style="float: right">
                            <span class="glyphicon glyphicon-off" aria-hidden="true"></span>
                        </a>

                        <form id="logout-form" action="{{ route('logout') }}" method="POST"
                            style="display: none;">
                            {{ csrf_field() }}
                        </form>

                    </div>
                    <!-- /menu footer buttons -->
                </div>
            </div>

            <!-- top navigation -->
            <div id="header" class="top_nav header sticky">
                <div class="nav_menu">
                    <nav>
                        {{-- <div class="nav toggle">
                            <a id="menu_toggle"><i class="fa fa-bars"></i></a>
                        </div> --}}

                        <ul class="nav navbar-nav navbar-right">
                            <li class="">
                                <a href="javascript:;" class="user-profile dropdown-toggle" data-toggle="dropdown"
                                    aria-expanded="false">
                                    Welcome {{ Auth::user()->name }}
                                    <span class=" fa fa-angle-down"></span>
                                </a>
                                <ul class="dropdown-menu dropdown-usermenu pull-right">

                                    <li><a href="{{ route('logout') }}"
                                            onclick="event.preventDefault();
                                                       document.getElementById('logout-form').submit();"><i
                                                class="fa fa-sign-out pull-right"></i> Log Out</a>
                                        <form id="logout-form" action="{{ route('logout') }}" method="POST"
                                            style="display: none;">
                                            {{ csrf_field() }}
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
            <!-- /top navigation -->

            <!-- page content -->
            <div class="right_col main-content" role="main">
                @yield('content')
            </div>
            <!-- /page content -->

            <!-- footer content -->
            <footer>
                <div class="pull-right">
                    @ All Rights Reserved.
                </div>
                <div class="clearfix"></div>
            </footer>
            <!-- /footer content -->
        </div>
    </div>

    <!-- jQuery -->
    <script src="/vendors/jquery/dist/jquery.min.js"></script>
    <!-- Bootstrap -->
    <script src="/vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <!-- FastClick -->
    <script src="/vendors/fastclick/lib/fastclick.js"></script>
    <!-- NProgress -->
    <script src="/vendors/nprogress/nprogress.js"></script>
    <!-- Chart.js -->
    <script src="/vendors/Chart.js/dist/Chart.min.js"></script>
    <!-- gauge.js -->
    <script src="/vendors/gauge.js/dist/gauge.min.js"></script>
    <!-- bootstrap-progressbar -->
    <script src="/vendors/bootstrap-progressbar/bootstrap-progressbar.min.js"></script>
    <!-- iCheck -->
    <script src="/vendors/iCheck/icheck.min.js"></script>
    <!-- Skycons -->
    <script src="/vendors/skycons/skycons.js"></script>
    <!-- Flot -->
    <script src="/vendors/Flot/jquery.flot.js"></script>
    <script src="/vendors/Flot/jquery.flot.pie.js"></script>
    <script src="/vendors/Flot/jquery.flot.time.js"></script>
    <script src="/vendors/Flot/jquery.flot.stack.js"></script>
    <script src="/vendors/Flot/jquery.flot.resize.js"></script>
    <!-- Flot plugins -->
    <script src="/vendors/flot.orderbars/js/jquery.flot.orderBars.js"></script>
    <script src="/vendors/flot-spline/js/jquery.flot.spline.min.js"></script>
    <script src="/vendors/flot.curvedlines/curvedLines.js"></script>
    <!-- DateJS -->
    <script src="/vendors/DateJS/build/date.js"></script>
    <!-- JQVMap -->
    <script src="/vendors/jqvmap/dist/jquery.vmap.js"></script>
    <script src="/vendors/jqvmap/dist/maps/jquery.vmap.world.js"></script>
    <script src="/vendors/jqvmap/examples/js/jquery.vmap.sampledata.js"></script>
    <!-- bootstrap-daterangepicker -->
    <script src="/vendors/moment/min/moment.min.js"></script>
    <script src="/vendors/bootstrap-daterangepicker/daterangepicker.js"></script>


    <!-- Custom Theme Scripts -->
    <script src="/build/js/custom.js"></script>


</body>

</html>
