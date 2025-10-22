@extends('layouts.app')

@section('content')
    <!--<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>-->
    <!-- Use jQuery 3.1.1 -->
    <script src="https://code.jquery.com/jquery-3.1.1.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <style>
        .container1 {
            max-width: 85%;
            margin: 20px auto;
            background: #F1F5F9;
            border-radius: 24px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.4);
            padding: 20px;
        }

        h1 {
            color: #333;
            text-align: center;
        }

        h2 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #333;
        }

        .section {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #ddd;
        }

        .section:last-child {
            border-bottom: none;
        }

        .section label {
            display: block;
            font-size: 14px;
            margin: 10px 0;
        }

        .section label input {
            margin-right: 10px;
        }

        .description {
            font-size: 12px;
            color: #666;
        }

        .title {
            color: #BF272D;
            margin-bottom: 5px;
        }

        .submit-btn {
            display: block;
            margin: 20px auto;
            padding: 10px 20px;
            background-color: #333;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        .submit-btn:hover {
            background-color: #555;
        }
    </style>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="container1">
            <h1>Label Printing Configuration</h1>
            <br><br><br><br>
            <form action="/submit-label-settings" method="POST">
                <div class="section">
                    <h2>Common Setting</h2>
                    <!--<label>-->
                    <!--    <input type="checkbox" name="show_logo"> Show Logo on Label-->
                    <!--    <span class="description">(Select the box to upload your brand’s logo to display on labels. Or, you may select "Use Channel Logo" to show on labels)</span>-->
                    <!--</label>-->
                    <!--<label>-->
                    <!--    <input type="checkbox" name="show_support"> Show Support Email/Mobile No-->
                    <!--    <span class="description">(Select the box to showcase support contact info on labels)</span>-->
                    <!--</label>-->
                    
                    <label>
                        <input type="checkbox" name="hide_customer_mobile"> Hide Customer Mobile Number
                        <!--<span class="description">(Select the box to hide the customer’s mobile numbers on labels)</span>-->
                    </label>
                    <label>
                        <input type="checkbox" name="hide_customer_barcode"> Hide Customer Order Barcode
                        <!--<span class="description">(Select the box to hide the customer’s order bar code on labels)</span>-->
                    </label>
                </div>
    
                <div class="section">
                    <h2>Warehouse Setting</h2>
                    <label>
                        <input type="checkbox" name="hide_pickup_address"> Hide Pickup Address
                    </label>
                    <label>
                        <input type="checkbox" name="hide_pickup_mobile"> Hide Pickup Mobile Number
                    </label>
                    <label>
                        <input type="checkbox" name="hide_pickup_contact"> Hide Pickup Contact Name
                    </label>
                    <!--<label>-->
                    <!--    <input type="checkbox" name="hide_rto_address"> Hide RTO Address-->
                    <!--</label>-->
                    <!--<label>-->
                    <!--    <input type="checkbox" name="hide_rto_mobile"> Hide RTO Mobile Number-->
                    <!--</label>-->
                    <!--<label>-->
                    <!--    <input type="checkbox" name="hide_rto_contact"> Hide RTO Contact Name-->
                    <!--</label>-->
                    <!--<label>-->
                    <!--    <input type="checkbox" name="hide_gst"> Hide GST Number-->
                    <!--</label>-->
                </div>
    
                <div class="section">
                    <h2>Hide Product Details</h2>
                    <label>
                        <input type="checkbox" name="hide_sku"> Hide SKU
                    </label>
                    <label>
                        <input type="checkbox" name="hide_qty"> Hide QTY
                    </label>
                    <!--<label>-->
                    <!--    <input type="checkbox" name="hide_discount"> Hide Discount Amount-->
                    <!--</label>-->
                    <label>
                        <input type="checkbox" name="hide_product"> Hide Product
                    </label>
                    <label>
                        <input type="checkbox" name="hide_order_amount"> Hide Order Collectable Amount
                        <!--<span class="description">(Select the box to hide the order (COD/Prepaid) value on labels)</span>-->
                    </label>
                    <!--<label>-->
                    <!--    <input type="checkbox" name="hide_total_amount"> Hide Actual Amount-->
                    <!--</label>-->
                    <!--<label>-->
                    <!--    <input type="checkbox" name="hide_gst_amount"> Hide GST-->
                    <!--</label>-->
                </div>
    
                <button type="submit" class="submit-btn">Submit</button>
            </form>
        </div>
    </div>
    <script>
        //         document.addEventListener("DOMContentLoaded", () => {
        //   const sections = ["section1", "section2", "section3"];
        //   const customersContainer = document.getElementById("customers");

        //   // Generate table rows for each customer
        //   customers.forEach((customer) => {
        //     const row = document.createElement("tr");

        //     // Customer Name
        //     const customerCell = document.createElement("td");
        //     customerCell.textContent = customer.name;
        //     row.appendChild(customerCell);

        //     // Section checkboxes
        //     sections.forEach((sectionId) => {
        //       const sectionCell = document.createElement("td");

        //       // Determine if this section is visible for the customer
        //       const isChecked = customer.user_preferences.some(
        //         (preference) => preference.section === sectionId && preference.is_visible
        //       );

        //       console.log(isChecked);

        //       const inputName = `preferences[${customer.id}][${sectionId}]`;

        //       sectionCell.innerHTML = `
    //         <input type="hidden" name="${inputName}" value="0">
    //         <input type="checkbox" name="${inputName}" value="1" ${isChecked ? "checked" : ""}>
    //       `;
        //       row.appendChild(sectionCell);
        //     });

        //     customersContainer.appendChild(row);
        //   });
        // });
    </script>
@endsection
