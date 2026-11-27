jQuery(document).ready(function($) {
    
    var lastGeocodedAddress = '';

    // Listen for blur events on all address fields
    $('#store_street, #store_suburb, #store_state, #store_postcode, #store_country').on('blur', function() {
        
        var provider = (typeof StoreLocatorAdminConfig !== 'undefined') ? StoreLocatorAdminConfig.provider : 'osm';
        
        // If internal search is selected, we don't geocode
        if (provider === 'internal') {
            return;
        }

        var street   = $('#store_street').val() || '';
        var suburb   = $('#store_suburb').val() || '';
        var state    = $('#store_state').val() || '';
        var postcode = $('#store_postcode').val() || '';
        var country  = $('#store_country').val() || '';

        var addressParts = [];
        if (street) addressParts.push(street);
        if (suburb) addressParts.push(suburb);
        if (state) addressParts.push(state);
        if (postcode) addressParts.push(postcode);
        if (country) addressParts.push(country);

        var fullAddress = addressParts.join(', ');

        // Don't geocode if address is empty or hasn't changed
        if (!fullAddress || fullAddress === lastGeocodedAddress) {
            return;
        }

        var $status = $('#store-locator-geocode-status');
        
        if (provider === 'google') {
            if (typeof google === 'undefined' || typeof google.maps === 'undefined') {
                $status.text('Google Maps API not loaded.').css('color', '#d63638');
                return;
            }

            $status.text('Fetching coordinates via Google...').css('color', '#2271b1');

            var geocoder = new google.maps.Geocoder();
            geocoder.geocode({ 'address': fullAddress }, function(results, status) {
                if (status === 'OK') {
                    $('#store_latitude').val(results[0].geometry.location.lat());
                    $('#store_longitude').val(results[0].geometry.location.lng());
                    
                    lastGeocodedAddress = fullAddress;
                    $status.text('Coordinates found!').css('color', '#007017');
                    setTimeout(function() { $status.text(''); }, 3000);
                } else {
                    $status.text('Geocode failed: ' + status).css('color', '#d63638');
                }
            });

        } else if (provider === 'osm') {
            
            $status.text('Fetching coordinates via OpenStreetMap...').css('color', '#2271b1');
            var nominatimUrl = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(fullAddress);

            $.ajax({
                url: nominatimUrl,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data && data.length > 0) {
                        $('#store_latitude').val(data[0].lat);
                        $('#store_longitude').val(data[0].lon);
                        
                        lastGeocodedAddress = fullAddress;
                        $status.text('Coordinates found!').css('color', '#007017');
                        setTimeout(function() { $status.text(''); }, 3000);
                    } else {
                        $status.text('Address not found.').css('color', '#d63638');
                    }
                },
                error: function() {
                    $status.text('Geocode request failed.').css('color', '#d63638');
                }
            });
        }
    });
});
