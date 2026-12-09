create table users(
    ID int unsigned auto_increment primary key,
    username varchar(50) unique not null,
    password_hash varchar(255) not null
);

create table crops(
    crop_id int unsigned auto_increment primary key,
    member_id int unsigned not null,
    crop_name varchar(100) not null,
    created_at datetime not null default current_timestamp,
    constraint fk_crops_member foreign key (member_id) references users(ID)
);

create table zones(
    zone_id int unsigned auto_increment primary key,
    zone_name varchar(100) not null
);

alter table crops
    add column variety varchar(100) null,
    add column transplant_date date not null,
    add column expected_harvest_date date not null,
    add column zone_id int unsigned not null,
    add constraint fk_crops_zone
        foreign key (zone_id) references zones(zone_id);

alter table crops
    add column is_favorite tinyint(1) not null default 0;