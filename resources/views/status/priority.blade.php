@extends('layouts.app')
@section('content')
<!DOCTYPE html>
<html>

<head>

  <style>
    #outerDiv {
      border: 0.1px outset tan;
      text-align: center;
      margin: 1%;
      background-color: #fbfbe2;
      border-radius: 4px;
      margin-top: 110px;
    }

    #innerDiv {

      border: 0.1px outset tan;
      text-align: center;
      margin: 1%;
      background-color: white;

    }

    #awb {
      margin-top: 10px;
      padding: 10px;
    }

    #lable {
      margin-top: 20px;
    }

    .headding {
      text-align: left;
      margin-left: 20px;
      color: black;

    }

    #button {
      margin-bottom: 50px;
      margin-left: 20px;
    }

    #messageDiv {
      margin: 20px;
      text-align: left;
    }

    .headingP {
      text-align: left;
      font-family: Times New Roman;
      margin-left: 15px;
      margin-bottom: 5px;
      font-size: 20px;
      font-weight: bold;
      float: left;
    }


    .col-sm-5 {
      display: flex;
      margin-left: 60%;
      margin-bottom: 10px;
      margin-top: -30px;
    }
  </style>



</head>


<body>

  <div id="outerDiv">

    <div id="innerDiv">
      <h4 class="headding">Mark and remove priority</h4>
      <hr>
      <div id="messageDiv">

        @if(Session::has('error_message'))
        <div class="alert alert-danger"><strong> {!! session('error_message') !!} </strong> </div>
        @endif

        <!-- message for priority marked -->
        @if(Session::has('message'))
        <?php $data = Session::get('message'); ?>
        @if($data['priority_marked']!='')
        <div class="alert alert-success"><strong> {!!'Priority marked:'!!} {!!$data['priority_marked']!!}</strong></div>
        @endif

        @if($data['not_found']!=''||$data['not_ofd']!=''||$data['not_found']!=''||$data['already_marked']!='')

        @if($data['not_found']!='')
        <div class="alert alert-danger"><strong>{!!'AWB number not Found:'!!} {!!strtoupper($data['not_found'])!!} </strong></div>
        @endif
        @if($data['not_ofd']!='')
        <div class="alert alert-danger"><strong>{!!'AWB number is not Out For Delivery:'!!} {!!strtoupper($data['not_ofd'])!!} </strong></div>
        @endif
        @if($data['already_marked']!='')
        <div class="alert alert-danger"><strong>{!!'Priority already marked:'!!} {!!strtoupper($data['already_marked'])!!} </strong></div>
        @endif
        @endif

        @endif

        <!-- message for priority remove -->
        @if(Session::has('message_remove'))
        <?php $data = Session::get('message_remove'); ?>
        @if($data['priority_marked']!='')
        <div class="alert alert-success"><strong> {!!'Priority removed:'!!} {!!$data['priority_marked']!!}</strong></div>
        @endif

        @if($data['not_found']!=''||$data['not_ofd']!=''||$data['not_found']!=''||$data['already_marked']!='')

        @if($data['not_found']!='')
        <div class="alert alert-danger"><strong>{!!'AWB number not Found:'!!} {!!strtoupper($data['not_found'])!!} </strong></div>
        @endif
        @if($data['not_ofd']!='')
        <div class="alert alert-danger"><strong>{!!'AWB number is not Out For Delivery:'!!} {!!strtoupper($data['not_ofd'])!!} </strong></div>
        @endif
        @if($data['already_marked']!='')
        <div class="alert alert-danger"><strong>{!!'Priority already removed:'!!} {!!strtoupper($data['already_marked'])!!} </strong></div>
        @endif
        @endif

        @endif


      </div>
      <form action="MarkPriority" method="POST">
        {{ csrf_field() }}
        <label for="awbnumbers" id="lable">Input AWB Numbers</label><br>
        <textarea id="awb" name="w3review" rows="4" cols="50" placeholder="Enter AWB."></textarea>
        <br><br>
        <input formaction="MarkPriority" class="btn btn-info" id="button" type="submit" value="Mark Priority"> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;

        <input formaction="RemovePriority" class="btn btn-info" type="submit" id="button" value="Remove Priority">

      </form>



    </div>
    <div id="tableHeadingDiv">
      <p class="headingP">Priority Packets of
        @if($sBranch =='')
        All
        @else
        {{$sBranch}}
        @endif
        Branch
      </p>
      <form action="/priority" method="POST">
        {{ csrf_field() }}
        <div class="col-sm-5">
          <label class="col-md-3 control-label" for="exampleInputEmail1">Select Branch
          </label>

          <div class="col-md-6">
            <select name="branch" id="ctl00_ContentPlaceHolder1_ddltype" class="form-control" style="width:300px;">
              <option value="All" style="color: #000000;">All</option>
              @foreach($branchs as $branchs)

              <option value={{$branchs->branch}} style="color: #000000;">{{$branchs->branch}}</option>

              @endforeach
              @if($sBranch!='')
              <option value={{$sBranch}} selected="selected">{{$sBranch}}</option>
              @endif
 
           </select>




          </div>
          <input class="btn btn-primary" type="submit" value="&nbsp;&nbsp;Filter&nbsp;&nbsp;">
        </div>
      </form>

    </div>




    <table class="table table-bordered" cellspacing="0" border="0" id="ctl00_ContentPlaceHolder1_GridView2" style="width:98%;border-collapse:collapse; margin-left: 15px;">
      <tbody>
        <tr>
          <th scope="col">S No</th>
          <th scope="col">AWB</th>
          <th scope="col">Branch</th>
          <th scope="col">Current Status</th>
          <th scope="col">Drs Code</th>
          <th scope="col">Delivery Boy</th>
          <th scope="col">Staus</th>

        </tr>



        <?php $count = 1; ?>
        @if(!empty($consignments))
        @foreach($consignments as $consignment)

        <tr>
          <td style="width:30px;">
            {{ $count++ }}
          </td>
          <td style="width:0px;">
            <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_hpwaybill" style="color:Black;"><strong>{{ $consignment->awb }}</strong></span>
          </td>
          <td style="width:0px;">
            <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_hpwaybill" style="color:Black;"><strong>{{ $consignment->branch }}</strong></span>
          </td>
          <td style="width:0px;">
            <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblcause4">{{ $consignment->current_status }}</span>
          </td>

          <td style="width:0px;">
            <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblcust">{{ $consignment->drs_code }}</span>
          </td>

          <td style="width:0px;">
            <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblvname">
              <?php

              if (isset($consignment->drs))
                echo $consignment->drs->delivery_boy;

              ?>

            </span>
          </td>

          <td style="width:0px;">
            <?php
            if ($consignment->current_status == 'Out for Delivery') {

              echo '<span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblvname" style="font-weight: bold; padding:3px; font-size: 17px; background-color:red; color:white;"> Open</span>';
            } else {
              echo '<span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblvname" style="font-weight: bold; padding:3px; font-size: 17px; background-color:green; color:white;"> Close</span>';
            }

            ?>


          </td>


        </tr>
        @endforeach
        @endif


      </tbody>
    </table>


  </div>




</body>

</html>





@endsection