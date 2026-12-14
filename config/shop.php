<?php

return [

    'name' => env('SHOP_NAME', "Meet's Shop"),

    // Money
    'currency_symbol' => '₹',
    'currency_code' => 'INR',

    // Shipping: free when the discounted subtotal reaches the threshold, otherwise a flat fee
    'free_shipping_threshold' => (float) env('SHOP_FREE_SHIPPING_OVER', 1000),
    'shipping_fee' => (float) env('SHOP_SHIPPING_FEE', 79),

    // Unpaid online-payment orders older than this are cancelled and their stock released
    'unpaid_order_minutes' => (int) env('SHOP_UNPAID_ORDER_MINUTES', 30),

    'max_qty_per_item' => 10,

    'states' => [
        'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat',
        'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh',
        'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab',
        'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
        'Uttarakhand', 'West Bengal', 'Andaman and Nicobar Islands', 'Chandigarh',
        'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Jammu and Kashmir', 'Ladakh',
        'Lakshadweep', 'Puducherry',
    ],

    // Suggestions for the city field (any city can still be typed)
    'cities' => [
        'Gujarat' => ['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Gandhinagar', 'Bhavnagar', 'Jamnagar', 'Anand', 'Nadiad', 'Mehsana'],
        'Maharashtra' => ['Mumbai', 'Pune', 'Nagpur', 'Nashik', 'Thane', 'Aurangabad'],
        'Delhi' => ['New Delhi', 'Dwarka', 'Rohini', 'Saket'],
        'Karnataka' => ['Bengaluru', 'Mysuru', 'Mangaluru', 'Hubballi'],
        'Tamil Nadu' => ['Chennai', 'Coimbatore', 'Madurai', 'Salem'],
        'Telangana' => ['Hyderabad', 'Warangal', 'Nizamabad'],
        'Uttar Pradesh' => ['Lucknow', 'Kanpur', 'Noida', 'Varanasi', 'Agra'],
        'Rajasthan' => ['Jaipur', 'Jodhpur', 'Udaipur', 'Kota'],
        'West Bengal' => ['Kolkata', 'Howrah', 'Siliguri'],
        'Madhya Pradesh' => ['Bhopal', 'Indore', 'Gwalior', 'Jabalpur'],
        'Kerala' => ['Kochi', 'Thiruvananthapuram', 'Kozhikode'],
        'Punjab' => ['Ludhiana', 'Amritsar', 'Jalandhar'],
    ],

    'order_statuses' => ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'],

    // Allowed admin transitions
    'status_flow' => [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ],
];
