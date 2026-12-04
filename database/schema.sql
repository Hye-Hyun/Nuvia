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