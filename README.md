# Store Locator

A customizable WordPress Store Locator plugin featuring a modern split-screen map view, slide-out drawer UI, AJAX pagination, and multiple map provider integrations.

## 🌟 Key Features

* **Modern Slide-Out Drawer UI:** Say goodbye to clunky, outdated map embeds. This plugin uses a sleek, mobile-responsive sliding drawer (configurable to open from the left or right) for a premium user experience.
* **Multiple Location Providers:** Choose between:
  * **Internal Search:** No API keys needed.
  * **OpenStreetMap:** Free, open-source routing and mapping.
  * **Google Maps Platform:** Enterprise-grade mapping (requires API key).
* **Advanced AJAX Search:** Instantly search for locations by Title, Street Address, Suburb/City, State, Postcode, or Country.
* **AJAX Pagination:** Seamlessly browse through massive lists of stores without page reloads.
* **Premium Badges:** Highlight sponsored or premium locations with custom image badges.
* **Bespoke SaaS Admin Dashboard:** A completely custom, masonry-grid settings page that makes configuring your locator an absolute joy.
* **Developer Friendly:** Easily trigger the drawer from any button or link on your site using a custom CSS class.

## 🚀 Installation

1. Upload the `store-locator` directory to your `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **Stores > Settings** to configure your Location Provider and layout preferences.

## ⚙️ Usage

### Adding Stores
1. Go to **Stores > Add New** in the WordPress admin dashboard.
2. Enter the store name as the title, and a description.
3. Fill out the **Store Details** meta box (Latitude, Longitude, Address, etc.).
4. Mark the store as **Premium** if you want it to stand out!

### Displaying the Locator

#### 1. Full-Page Interactive Split-Screen Locator
To display the complete interactive map and store list view on any page:
```text
[store_locator_page]
```
*(Optional parameters: `[store_locator_page country="au" zoom="5"]`)*

#### 2. Slide-Out Drawer Trigger
To display a button that triggers the slide-out drawer:
```text
[store_locator]
```

Alternatively, you can turn **any existing button or link** on your website into a trigger by adding your custom CSS class (configured in settings, defaults to `.store-locator-trigger`). For example:

```html
<a href="#" class="store-locator-trigger">Find a Store Near Me</a>
```

## 🎨 Configuration Options

Navigate to **Stores > Settings** to customize:
* **Location Provider:** Internal, OpenStreetMap, or Google Maps.
* **Google API Key:** Enter your key if using Google Maps.
* **Search Radius:** Set the maximum distance (in kilometers) to search for nearby stores.
* **Stores Per Page:** Configure how many stores load via AJAX when browsing all locations.
* **Drawer Width:** Set the exact pixel width of the slide-out drawer.
* **Drawer Position:** Toggle the drawer to slide out from the Left or Right side of the screen.
* **Premium Badge Image:** Upload a custom icon for premium stores.
* **Trigger Class:** Define a custom CSS class to trigger the drawer globally.

## 💻 Tech Stack
- **Backend:** WordPress Plugin API (Custom Post Types, Settings API, Admin AJAX).
- **Frontend:** Vanilla JavaScript, CSS3 (Keyframe animations, Flexbox, CSS Grid).
- **Admin UI:** Custom bespoke CSS Grid layout bypassing native WP table structures.
