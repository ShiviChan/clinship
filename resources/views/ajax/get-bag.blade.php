<label class="col-md-4 control-label" for="bag_code">
    Bag Code
</label>
<div class="col-md-5">
    <input class="form-control" id="bag_code" name="bag_code" readonly="" type="text" value="{{ $bag_code }}">
        @if ($errors->has('bag_code'))
        <span class="help-block">
            <strong>
                {{ $errors->first('bag_code') }}
            </strong>
        </span>
        @endif
    </input>
</div>
