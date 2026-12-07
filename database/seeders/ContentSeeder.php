<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * The public content: the two area guides with their map points, and the four
 * homes with their rooms. Written before Mohit's own photos, facts and prices
 * arrived, so each home carries a private note to check it. Adds only what is
 * missing (matched by slug), so it never overwrites edits made in the admin.
 *
 * Map points for places are approximate; edit them in the admin if needed.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [];
        foreach ($this->areas() as $slug => $data) {
            $places = $data['places'];
            unset($data['places']);

            $area = Area::query()->firstOrCreate(['slug' => $slug], $data);
            if ($area->wasRecentlyCreated) {
                foreach ($places as [$name, $category, $detail, $lat, $lng, $highlight]) {
                    $area->places()->create(compact('name', 'category', 'detail', 'lat', 'lng') + ['is_highlight' => $highlight]);
                }
            }
            $areas[$slug] = $area;
        }

        foreach ($this->homes() as $slug => $data) {
            $rooms = $data['rooms'] ?? [];
            unset($data['rooms']);
            $data['area_id'] = $areas[$data['area']]->id;
            unset($data['area']);

            $property = Property::query()->firstOrCreate(['slug' => $slug], $data + [
                'status' => 'published',
                'private_notes' => 'Starter details, written before Mohit\'s own photos and facts arrived. Check the description, rooms, prices and map point, then add photos.',
            ]);

            if ($property->wasRecentlyCreated) {
                foreach ($rooms as $i => $room) {
                    Room::query()->create($room + ['property_id' => $property->id, 'sort_order' => $i + 1]);
                }
            }
        }
    }

    private function areas(): array
    {
        return [
            'clapham-junction' => [
                'region' => 'london',
                'name' => 'Clapham Junction and Battersea',
                'tagline' => 'Trains every few minutes, two big parks, the river and royal London close by.',
                'intro' => "Clapham Junction is in Battersea, in south-west London. Despite the name, it isn't in Clapham at all. It is one of the best-connected places in London: trains to Victoria and Waterloo take under 10 minutes, all day and late into the night.",
                'sections' => [
                    ['heading' => 'Getting about', 'body' => "Clapham Junction is one of the busiest railway stations in Europe. Trains reach London Victoria and London Waterloo in under 10 minutes. The London Overground runs from here across south and east London, and north to Willesden Junction and Stratford. Southern trains go straight to Gatwick Airport in about half an hour.\n\nLots of buses stop by the station, including night buses, and the Northern line is a short bus ride away at Clapham Common or Battersea Power Station."],
                    ['heading' => 'Parks and the river', 'body' => "Battersea Park is about 20 minutes' walk away: 200 acres of gardens beside the Thames, with a boating lake, a children's zoo and the Peace Pagoda.\n\nClapham Common and Wandsworth Common are both a short walk up the hill. They have cafés, ponds, sports pitches and plenty of space to breathe."],
                    ['heading' => 'Shops, food and markets', 'body' => "Northcote Road is lined with independent shops, delis, cafés and restaurants, and has a street market. St John's Road and Lavender Hill, by the station, have the big names and supermarkets.\n\nIn the evening, the Clapham Grand, an old Victorian music hall on St John's Hill, puts on gigs and club nights. Battersea Arts Centre, in the old town hall on Lavender Hill, has theatre, comedy and a café."],
                    ['heading' => 'Battersea Power Station', 'body' => 'The famous power station by the river, with its four white chimneys, has been brought back to life as shops, restaurants and offices. A glass lift, Lift 109, takes you up one of the chimneys for views right across London. It has its own Northern line station.'],
                    ['heading' => 'Royal London, close by', 'body' => "Buckingham Palace is about three miles away. Take the train to Victoria, then walk past the Royal Mews to the palace in about 10 minutes. St James's Park, Westminster and the Houses of Parliament are a short walk further.\n\nChelsea and the King's Road are just across the river, over Albert Bridge or Battersea Bridge."],
                    ['heading' => 'Everyday life', 'body' => "The area is looked after by Wandsworth Council, whose council tax has long been one of the lowest in the country. There are GP surgeries, pharmacies, gyms and a leisure centre with a pool nearby. The nearest A&E departments are at St George's Hospital in Tooting and at Chelsea and Westminster Hospital."],
                ],
                'facts' => [
                    ['label' => 'Postcode', 'value' => 'SW11'],
                    ['label' => 'Council', 'value' => 'Wandsworth'],
                    ['label' => 'To Victoria or Waterloo', 'value' => 'Under 10 minutes by train'],
                    ['label' => 'To Gatwick Airport', 'value' => 'About 30 minutes by train'],
                    ['label' => 'To Buckingham Palace', 'value' => 'About 3 miles'],
                    ['label' => 'Nearest big park', 'value' => 'Battersea Park, 200 acres'],
                ],
                'transport' => [
                    ['name' => 'Clapham Junction', 'detail' => 'National Rail, and the London Overground (Mildmay and Windrush lines)'],
                    ['name' => 'Battersea Power Station', 'detail' => 'Northern line'],
                    ['name' => 'Clapham Common', 'detail' => 'Northern line'],
                    ['name' => 'Buses', 'detail' => 'Many routes along Lavender Hill, St John\'s Road and Falcon Road, including night buses'],
                ],
                'lat' => 51.4643,
                'lng' => -0.1705,
                'zoom' => 14,
                'hero_image' => 'battersea',
                'sort_order' => 1,
                // name, category, detail, lat, lng, highlight
                'places' => [
                    ['Clapham Junction station', 'transport', 'Trains to Victoria and Waterloo in under 10 minutes, and the London Overground', 51.4643, -0.1705, true],
                    ['Battersea Power Station station', 'transport', 'Northern line to the West End and the City', 51.4797, -0.1419, false],
                    ['Clapham Common station', 'transport', 'Northern line', 51.4618, -0.1384, false],
                    ['Battersea Park', 'park', '200 acres by the river: boating lake, children\'s zoo and the Peace Pagoda', 51.4791, -0.1580, true],
                    ['Clapham Common', 'park', 'A big open common with cafés, ponds and sports pitches', 51.4580, -0.1480, false],
                    ['Wandsworth Common', 'park', 'Ponds, trees and open grass, a short walk up the hill', 51.4530, -0.1720, false],
                    ['Northcote Road', 'shopping', 'Independent shops, delis, restaurants and a street market', 51.4567, -0.1653, true],
                    ['Battersea Power Station', 'landmark', 'Shops, restaurants and Lift 109, the glass lift up a chimney', 51.4818, -0.1446, true],
                    ['Battersea Arts Centre', 'culture', 'Theatre, comedy and a café in the old town hall', 51.4648, -0.1611, false],
                    ['The Clapham Grand', 'culture', 'A Victorian music hall with gigs and club nights', 51.4620, -0.1714, false],
                    ['Buckingham Palace', 'landmark', 'About 3 miles: the train to Victoria, then a 10-minute walk', 51.5014, -0.1419, true],
                    ['Houses of Parliament', 'landmark', 'Westminster and Big Ben, about 20 minutes away', 51.4995, -0.1248, false],
                    ['King\'s Road, Chelsea', 'shopping', 'Shops and restaurants, across the river over Albert Bridge', 51.4865, -0.1720, false],
                    ['Latchmere Leisure Centre', 'sport', 'Swimming pool and gym', 51.4705, -0.1662, false],
                    ['St George\'s Hospital', 'health', 'The nearest major A&E, in Tooting', 51.4269, -0.1749, false],
                    ['Chelsea and Westminster Hospital', 'health', 'A&E across the river in Chelsea', 51.4843, -0.1817, false],
                ],
            ],
            'dorking-surrey-hills' => [
                'region' => 'surrey',
                'name' => 'Dorking and the Surrey Hills',
                'tagline' => 'A market town in the hills, with woods, vineyards and walks from the door.',
                'intro' => 'Dorking is an old market town in the Surrey Hills, about 25 miles south-west of central London. It is surrounded by some of the greenest countryside in the south-east, yet trains reach London in about an hour.',
                'sections' => [
                    ['heading' => 'The Surrey Hills', 'body' => "The Surrey Hills became one of England's first protected landscapes in 1958, and is now a National Landscape. Box Hill, Ranmore Common and Leith Hill are all close by, with walks for every level and long views across the Weald."],
                    ['heading' => 'Box Hill and the River Mole', 'body' => 'Box Hill, looked after by the National Trust, is famous for the view from the top and for the stepping stones across the River Mole at its foot. It is a favourite with walkers and cyclists, and was on the route of the 2012 Olympic road race.'],
                    ['heading' => 'Food and wine', 'body' => 'Denbies Wine Estate, on the edge of town, is one of the largest vineyards in England, with tours, tastings and a restaurant. Dorking itself has independent cafés, old coaching inns and plenty of places to eat.'],
                    ['heading' => 'The old town', 'body' => 'West Street is known for its antique shops, and the town centre has a good mix of independent and high-street shops. Dorking Halls shows films and puts on concerts and shows.'],
                    ['heading' => 'Getting there', 'body' => "Dorking has three railway stations, with trains to London Waterloo and London Victoria, and across to Guildford and Gatwick Airport. Gatwick is also about 25 minutes away by car, and the M25 is close by at Leatherhead.\n\nFrom Clapham Junction, trains reach Dorking in under an hour, so it is an easy escape from the London homes."],
                ],
                'facts' => [
                    ['label' => 'County', 'value' => 'Surrey'],
                    ['label' => 'Council', 'value' => 'Mole Valley'],
                    ['label' => 'To London', 'value' => 'About an hour by train'],
                    ['label' => 'To Gatwick Airport', 'value' => 'About 25 minutes by car'],
                    ['label' => 'Countryside', 'value' => 'Surrey Hills National Landscape'],
                ],
                'transport' => [
                    ['name' => 'Dorking', 'detail' => 'Trains to London Waterloo and London Victoria'],
                    ['name' => 'Dorking Deepdene', 'detail' => 'Trains to Guildford and Gatwick Airport (North Downs line)'],
                    ['name' => 'Dorking West', 'detail' => 'North Downs line'],
                    ['name' => 'Roads', 'detail' => 'The A24 to London and the coast, and the M25 at Leatherhead (junction 9)'],
                ],
                'lat' => 51.2330,
                'lng' => -0.3300,
                'zoom' => 12,
                'hero_image' => 'leafy',
                'sort_order' => 2,
                'places' => [
                    ['Dorking station', 'transport', 'Trains to London Waterloo and London Victoria', 51.2410, -0.3243, true],
                    ['Dorking Deepdene station', 'transport', 'North Downs line to Guildford and Gatwick Airport', 51.2389, -0.3253, false],
                    ['Box Hill', 'park', 'National Trust hill with famous views and walks', 51.2557, -0.3128, true],
                    ['The Stepping Stones', 'park', 'Cross the River Mole on stepping stones at the foot of Box Hill', 51.2540, -0.3220, false],
                    ['Denbies Wine Estate', 'food', 'One of England\'s largest vineyards: tours, tastings and a restaurant', 51.2462, -0.3326, true],
                    ['Ranmore Common', 'park', 'Woods and open downland on the North Downs Way', 51.2440, -0.3640, false],
                    ['Leith Hill Tower', 'landmark', 'The highest point in south-east England, with views to the sea on a clear day', 51.1757, -0.3708, true],
                    ['Polesden Lacey', 'culture', 'An Edwardian country house and gardens (National Trust)', 51.2603, -0.3752, false],
                    ['West Street', 'shopping', 'Antique shops and independent stores', 51.2318, -0.3346, false],
                    ['Dorking Halls', 'culture', 'Films, concerts and shows', 51.2337, -0.3262, false],
                    ['East Surrey Hospital', 'health', 'The nearest A&E, in Redhill', 51.2181, -0.1643, false],
                    ['Gatwick Airport', 'transport', 'About 25 minutes by car', 51.1537, -0.1821, false],
                ],
            ],
        ];
    }

    private function homes(): array
    {
        $bills = 'Gas, electricity, water, council tax and broadband';

        return [
            'junction-flat' => [
                'area' => 'clapham-junction',
                'name' => 'Junction Flat',
                'headline' => 'Three double rooms in a bright flat, a few minutes from Clapham Junction station',
                'summary' => 'A three-bedroom flat in a former council block, let room by room. Shared kitchen, bathroom and living room, with bills and broadband included.',
                'description' => "A well-kept three-bedroom flat in a solid, brick-built former council block, a few minutes' walk from Clapham Junction station. Each bedroom is let on its own, so you share the kitchen, bathroom and living room with two other people.\n\nThe rooms come furnished with a bed, wardrobe, desk and chair. Bills are included: gas, electricity, water, council tax and broadband.\n\nThe flat is looked after directly by the family who own it, not an agency. Repairs can be reported online at any time, day or night.",
                'property_type' => 'flat',
                'building' => 'Former council block',
                'let_type' => 'rooms',
                'bedrooms' => 3,
                'bathrooms' => 1,
                'receptions' => 1,
                'floor_level' => 'Third floor',
                'has_lift' => false,
                'outdoor_space' => 'Balcony',
                'furnished' => 'furnished',
                'bills_included' => true,
                'bills_note' => $bills,
                'council' => 'Wandsworth',
                'council_tax_band' => 'C',
                'epc_rating' => 'C',
                'has_gas' => true,
                'availability' => 'available',
                'available_from' => now()->addMonth()->startOfMonth()->addDays(8)->toDateString(),
                'town' => 'London',
                'postcode' => 'SW11',
                'location_label' => "A few minutes' walk from Clapham Junction station",
                'public_lat' => 51.4655,
                'public_lng' => -0.1676,
                'features' => ['Fully furnished rooms', 'Bills and broadband included', 'Gas central heating', 'Washing machine', 'Balcony', 'Five minutes to the station'],
                'house_rules' => ['No smoking inside', 'Quiet after 11pm on weeknights', 'Let housemates know if a guest is staying over', 'Keep the kitchen and bathroom tidy (a rota helps)'],
                'placeholder_art' => 'block',
                'is_featured' => true,
                'sort_order' => 1,
                'rooms' => [
                    ['slug' => 'room-1', 'name' => 'Room 1', 'room_type' => 'double', 'size_sqm' => 12, 'floor' => 'Third floor', 'description' => 'The biggest room: a bright double at the front of the flat, with a large window, a double bed, wardrobe and desk.', 'features' => ['Double bed', 'Large window', 'Wardrobe', 'Desk and chair'], 'rent_pcm' => 95000, 'availability' => 'available', 'available_from' => now()->addMonth()->startOfMonth()->addDays(8)->toDateString()],
                    ['slug' => 'room-2', 'name' => 'Room 2', 'room_type' => 'double', 'size_sqm' => 11, 'floor' => 'Third floor', 'description' => 'A quiet double room at the back, looking over the gardens.', 'features' => ['Double bed', 'Wardrobe', 'Desk and chair'], 'rent_pcm' => 80000, 'availability' => 'let'],
                    ['slug' => 'room-3', 'name' => 'Room 3', 'room_type' => 'double', 'size_sqm' => 9, 'floor' => 'Third floor', 'description' => 'A cosy small double with a built-in wardrobe. Best for one person.', 'features' => ['Small double bed', 'Built-in wardrobe', 'Shelves'], 'rent_pcm' => 77500, 'availability' => 'let'],
                ],
            ],
            'park-flat' => [
                'area' => 'clapham-junction',
                'name' => 'Park Flat',
                'headline' => 'Two double rooms in a friendly flat between Clapham Junction and Battersea Park',
                'summary' => 'A two-bedroom flat in a former council block, let room by room. Shared kitchen and bathroom, with bills and broadband included.',
                'description' => "A tidy two-bedroom flat in a brick-built former council block, between Clapham Junction and Battersea Park. Each double room is let on its own, so you share the kitchen and bathroom with one other person.\n\nBoth rooms come furnished with a double bed, wardrobe and desk. Bills are included: gas, electricity, water, council tax and broadband.\n\nBattersea Park is about 15 minutes' walk away, and Clapham Junction station about 10.",
                'property_type' => 'flat',
                'building' => 'Former council block',
                'let_type' => 'rooms',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'receptions' => 0,
                'floor_level' => 'Second floor',
                'has_lift' => false,
                'furnished' => 'furnished',
                'bills_included' => true,
                'bills_note' => $bills,
                'council' => 'Wandsworth',
                'council_tax_band' => 'B',
                'epc_rating' => 'C',
                'has_gas' => true,
                'availability' => 'coming_soon',
                'town' => 'London',
                'postcode' => 'SW11',
                'location_label' => 'Between Clapham Junction and Battersea Park',
                'public_lat' => 51.4705,
                'public_lng' => -0.1640,
                'features' => ['Furnished double rooms', 'Bills and broadband included', 'Gas central heating', 'Washing machine', '15 minutes to Battersea Park'],
                'house_rules' => ['No smoking inside', 'Quiet after 11pm on weeknights', 'Keep the kitchen and bathroom tidy'],
                'placeholder_art' => 'block',
                'is_featured' => true,
                'sort_order' => 2,
                'rooms' => [
                    ['slug' => 'room-1', 'name' => 'Room 1', 'room_type' => 'double', 'size_sqm' => 11, 'floor' => 'Second floor', 'description' => 'A light double room with a double bed, wardrobe and desk.', 'features' => ['Double bed', 'Wardrobe', 'Desk and chair'], 'rent_pcm' => 80000, 'availability' => 'let'],
                    ['slug' => 'room-2', 'name' => 'Room 2', 'room_type' => 'double', 'size_sqm' => 10, 'floor' => 'Second floor', 'description' => 'A comfortable double room overlooking the courtyard.', 'features' => ['Double bed', 'Wardrobe', 'Desk and chair'], 'rent_pcm' => 80000, 'availability' => 'let', 'available_from' => now()->addMonths(3)->startOfMonth()->toDateString()],
                ],
            ],
            'hill-house' => [
                'area' => 'clapham-junction',
                'name' => 'Hill House',
                'headline' => 'A small semi-detached house with a garden, up the hill from Clapham Junction',
                'summary' => 'A two-bedroom semi-detached house with its own garden, let as a whole home. Close to Northcote Road and the commons.',
                'description' => "A charming small semi-detached house, a short walk up the hill from Clapham Junction towards Northcote Road and the commons. It has a living room, a kitchen with space to eat, two bedrooms, a bathroom and a private garden.\n\nIt is let as a whole home, unfurnished, and is let at the moment. Register your interest and we will tell you when it next becomes available.",
                'property_type' => 'house',
                'building' => 'Semi-detached house',
                'let_type' => 'whole',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'receptions' => 1,
                'outdoor_space' => 'Private garden',
                'furnished' => 'unfurnished',
                'bills_included' => false,
                'council' => 'Wandsworth',
                'council_tax_band' => 'D',
                'epc_rating' => 'D',
                'has_gas' => true,
                'rent_pcm' => 275000,
                'availability' => 'let',
                'town' => 'London',
                'postcode' => 'SW11',
                'location_label' => 'Up the hill, near Northcote Road',
                'public_lat' => 51.4580,
                'public_lng' => -0.1640,
                'features' => ['Private garden', 'Two bedrooms', 'Kitchen with space to eat', 'Gas central heating', 'Near Northcote Road and the commons'],
                'house_rules' => ['No smoking inside', 'Pets considered: please ask'],
                'placeholder_art' => 'semi',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            'surrey-hills-cottage' => [
                'area' => 'dorking-surrey-hills',
                'name' => 'Surrey Hills Cottage',
                'headline' => 'A peaceful cottage for short stays, close to Box Hill and the Surrey Hills',
                'summary' => 'A cosy two-bedroom cottage for weekends and holidays, sleeping up to four, with walks, vineyards and village pubs nearby.',
                'description' => "A cosy cottage on the edge of Dorking, surrounded by the green of the Surrey Hills. It sleeps up to four in two bedrooms, with a well-equipped kitchen, a comfortable living room and a small garden.\n\nBox Hill, Denbies Wine Estate and miles of footpaths are close by, and trains from Dorking reach London in about an hour. Bed linen, towels and Wi-Fi are included, and the cottage is cleaned between every stay.",
                'property_type' => 'cottage',
                'building' => 'Cottage',
                'let_type' => 'short_stay',
                'bedrooms' => 2,
                'bathrooms' => 1,
                'receptions' => 1,
                'outdoor_space' => 'Small garden',
                'furnished' => 'furnished',
                'bills_included' => true,
                'council' => 'Mole Valley',
                'epc_rating' => 'D',
                'has_gas' => false,
                'nightly_from' => 14500,
                'min_nights' => 2,
                'max_guests' => 4,
                'availability' => 'available',
                'town' => 'Dorking',
                'location_label' => 'On the edge of Dorking, near Box Hill',
                'public_lat' => 51.2445,
                'public_lng' => -0.3200,
                'features' => ['Sleeps 4', 'Two bedrooms', 'Wi-Fi', 'Bed linen and towels', 'Small garden', 'Parking for one car', 'Walks nearby'],
                'house_rules' => ['Check in from 3pm, check out by 11am', 'No parties or events', 'No smoking', 'Dogs welcome by arrangement'],
                'placeholder_art' => 'cottage',
                'is_featured' => true,
                'sort_order' => 4,
            ],
        ];
    }
}
