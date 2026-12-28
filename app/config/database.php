<?php
use MongoDB\Client;
use MongoDB\Database;

function mongoClient(): Client {
    static $client = null;
    if ($client === null) {
        $uri = env('MONGODB_URI', 'mongodb://localhost:27017');
        $client = new Client($uri, [], ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']]);
    }
    return $client;
}
function db(): Database {
    return mongoClient()->selectDatabase(env('MONGODB_DATABASE', 'apotek'));
}
function col(string $name) { return db()->selectCollection($name); }
