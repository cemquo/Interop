<?php

const CONF = [
    'lat'   => '48.6822',
    'lon'   => '6.1862',
    'city'  => 'Nancy',
    'auth'  => '&_auth=ARsDFFIsBCZRfFtsD3lSe1Q8ADUPeVRzBHgFZgtuAH1UMQNgUTNcPlU5VClSfVZkUn8AYVxmVW0Eb1I2WylSLgFgA25SNwRuUT1bPw83UnlUeAB9DzFUcwR4BWMLYwBhVCkDb1EzXCBVOFQoUmNWZlJnAH9cfFVsBGRSPVs1UjEBZwNkUjIEYVE6WyYPIFJjVGUAZg9mVD4EbwVhCzMAMFQzA2JRMlw5VThUKFJiVmtSZQBpXGtVbwRlUjVbKVIuARsDFFIsBCZRfFtsD3lSe1QyAD4PZA==&_c=19f3aa7d766b6ba91191c8be71dd1ab2',
    'urls'  => [
        'geo'     => 'https://ip-api.com/json/%s?fields=status,city,lat,lon',
        'weather' => 'https://www.infoclimat.fr/public-api/gfs/xml?_ll=%s,%s',
        'traffic' => 'https://carto.g-ny.eu/data/cifs/cifs_waze_v2.json',
        'geocod'  => 'https://data.geopf.fr/geocodage/search?q=%s&limit=1',
        'atmo'    => 'https://services3.arcgis.com/Is0UwT37raQYl9Jj/arcgis/rest/services/ind_grandest/FeatureServer/0/query?where=lib_zone%3D%27Nancy%27&outFields=*&f=json',
        'covid'   => 'https://www.data.gouv.fr/fr/datasets/r/d0658e3e-6395-46fd-9e96-a88701ada4b1',
        'sumeau'  => 'https://static.data.gouv.fr/resources/surveillance-du-sars-cov-2-dans-les-eaux-usees-sumeau/20260102-093111/sumeau-indicateurs.csv'
    ],
    'poi_addr' => 'Place Thiers, 54000 Nancy' // Gare de Nancy
];
