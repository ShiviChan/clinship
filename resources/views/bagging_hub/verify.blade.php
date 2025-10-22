@extends('layouts.app')

@section('content')
<style>
/* Style the Image Used to Trigger the Modal */
#myImg {
  border-radius: 5px;
  cursor: pointer;
  transition: 0.3s;
}

#myImg:hover {opacity: 0.7;}

/* The Modal (background) */
.modal {
  display: none; /* Hidden by default */
  position: fixed; /* Stay in place */
  /*z-index: 1;*/ /* Sit on top */
  padding-top: 100px; /* Location of the box */
  left: 0;
  top: 0;
  width: 100%; /* Full width */
  height: 100%; /* Full height */
  overflow: auto; /* Enable scroll if needed */
  background-color: rgb(0,0,0); /* Fallback color */
  background-color: rgba(0,0,0,0.6); /* Black w/ opacity */
}

/* Modal Content (Image) */
.modal-content {
  margin: auto;
  display: block;
  width: 100%;
  max-width: 900px;
}

/* Caption of Modal Image (Image Text) - Same Width as the Image */
#caption {
  margin: auto;
  display: block;
  width: 80%;
  max-width: 700px;
  text-align: center;
  color: #ccc;
  padding: 10px 0;
  height: 150px;
}

/* Add Animation - Zoom in the Modal */
.modal-content, #caption {
  animation-name: zoom;
  animation-duration: 0.6s;
}

@keyframes zoom {
  from {transform:scale(0)}
  to {transform:scale(1)}
}

/* The Close Button */
.close {
  position: absolute;
  top: 15px;
  right: 35px;
  color: #f1f1f1;
  font-size: 40px;
  font-weight: bold;
  transition: 0.3s;
}

.close:hover,
.close:focus {
  color: #bbb;
  text-decoration: none;
  cursor: pointer;
}

/* 100% Image Width on Smaller Screens */
@media only screen and (max-width: 700px){
  .modal-content {
    width: 100%;
  }
}
</style>
<div class="container">
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="panel panel-default">
                <div class="panel-heading">
                    Verify Master Bag 
                </div>

                <div class="panel-body">
                    <div class="row">
                    <div class="col-md-7 col-md-offset-1">
                            <strong>Bag Code :</strong> {{ $bag->bag_code }}
                        <br /><br />
                        <strong>Bag Status :</strong>
                        @if($bag->is_verified) 
                          Verified
                        @else
                          In Transit
                        @endif    
                        <br /><br />
                            <strong>Co-Loader :</strong> {{ $bag->coloaders->name }}
                        <br /><br />
                            <strong>Source HUB  : </strong>{{ $bag->source }}
                        <br /><br />
                        <strong>Bags : </strong>
                        @foreach($bag->coloaderbags as $coloaderbag)                        
                                {{ $coloaderbag->bag_code }}
                        @endforeach
                        <br /><br />
                        <strong>Consignments Count : </strong>{{ count($bag->consigments) }}
                        <br /><br />
                        <strong>Consignments : </strong>
                        @foreach($bag->consigments as $cons)                        
                                {{ $cons->awb }}, 
                        @endforeach
                    </div>
                    <div class="col-md-4">
                        <strong>CD Slip</strong><br /><br />
                        <img id="myImg" src="{{ Storage::url("$bag->imgName") }}" height="250" style="width:100%;max-width:250px;">

                        <!-- The Modal -->
                        <div id="myModal" class="modal">

                          <!-- The Close Button -->
                          <span class="close">&times;</span>

                          <!-- Modal Content (The Image) -->
                          <img class="modal-content" id="img01">

                          <!-- Modal Caption (Image Text) -->
                          <div id="caption"></div>
                        </div>
                    </div>
                    </div>
                    <hr>
                    @if(!$bag->is_verified)
                     <form class="form-horizontal form-prevent-multiple-submits"  method="POST" action="/bagging-in/updateBagVerification/{{ $bag->id }}">
                        {{ csrf_field() }}
                        {{ method_field('PUT') }}


                        <div class="form-group{{ $errors->has('verify') ? ' has-error' : '' }}">
                            <label for="verify" class="col-md-4 control-label">Bag Verification Status</label>

                            <div class="col-md-4">
                                <select id="verify" class="form-control" name="verify"  required autofocus>
                                    <option value="">Choose Bag Verification</option>
                                    <option value="1" @if($bag->is_verified) selected  @endif  >Verified</option>
                                </select>
                                @if ($errors->has('verify'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('verify') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="col-md-6 col-md-offset-4">
                                <button type="submit" class="btn btn-primary button-prevent-multiple-submits">
                                    Update
                                </button>
                            </div>
                        </div>

                    </form>
                    @endif



                </div>



            </div>
        </div>
    </div>
    <div id="loader"></div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>

<script type="text/javascript">

    jQuery(document).ready(function($){

        $('#loader').hide();

        $(function() {
            $('form').submit(function(e) {
              $('#loader').show();
            });
          });

        });
    // Get the modal
var modal = document.getElementById("myModal");

// Get the image and insert it inside the modal - use its "alt" text as a caption
var img = document.getElementById("myImg");
var modalImg = document.getElementById("img01");
var captionText = document.getElementById("caption");
img.onclick = function(){
  modal.style.display = "block";
  modalImg.src = this.src;
  captionText.innerHTML = this.alt;
}

// Get the <span> element that closes the modal
var span = document.getElementsByClassName("close")[0];

// When the user clicks on <span> (x), close the modal
span.onclick = function() {
  modal.style.display = "none";
}

</script>
@endsection
