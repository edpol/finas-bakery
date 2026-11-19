FROM php:8.2-fpm-alpine

WORKDIR /var/www

RUN apk update && apk upgrade && \
    apk add bash && \
    apk add --no-cache composer sqlite-dev && \
    docker-php-ext-install pdo pdo_sqlite && \
    apk add --update nodejs npm && \
    npm install -g yarn

RUN composer self-update && \
    composer global require laravel/installer

# color prompt
RUN echo $'force_color_prompt=yes \n\
export PS1="\[\e[32m\]\u\[\e[m\]@\[\e[36m\]\h\[\e[m\]:\w\$ "' >> ~/.bashrc

#ENTRYPOINT ["run.sh"]
#RUN apk add curl

