#!/bin/bash

# SimDive Docker Startup Script

echo "=========================================="
echo "  SimDive - Docker Startup"
echo "=========================================="
echo ""

# Check if .env file exists
if [ ! -f .env ]; then
    echo "⚠️  .env file not found!"
    echo "Creating .env file..."
    cat > .env << EOF
APP_NAME=SimDive
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=simdive_db
DB_USERNAME=simdive
DB_PASSWORD=simdive_password_123

REDIS_HOST=redis
REDIS_PORT=6379

GROQ_API_KEY=your_groq_api_key_here
JUDGE0_API_KEY=your_judge0_api_key_here

ML_SERVICE_URL=http://ml-services:5000
PISTON_URL=http://piston:2000
EOF
    echo "✅ .env file created. Please update with your API keys."
fi

# Check if ml-services/.env exists
if [ ! -f ml-services/.env ]; then
    echo "⚠️  ml-services/.env file not found!"
    echo "Creating ml-services/.env file..."
    cat > ml-services/.env << EOF
GROQ_API_KEY=your_groq_api_key_here
GROQ_MODEL=llama-3.3-70b-versatile
JUDGE0_API_KEY=your_judge0_api_key_here
JUDGE0_API_URL=http://judge0:2358
PISTON_URL=http://piston:2000
REDIS_HOST=redis
REDIS_PORT=6379
DATABASE_URL=postgresql://simdive:simdive_password_123@postgres:5432/simdive_db
EOF
    echo "✅ ml-services/.env file created. Please update with your API keys."
fi

echo ""
echo "Starting Docker containers..."
echo ""

# Start containers
docker-compose -f docker-compose-piston.yml up -d

echo ""
echo "Waiting for services to be healthy..."
sleep 10

# Check service health
echo ""
echo "Checking service status..."
echo ""

# Check Piston
echo -n "Piston API: "
if curl -s http://localhost:2000/api/v1/runtimes > /dev/null; then
    echo "✅ Running (http://localhost:2000)"
else
    echo "❌ Not responding"
fi

# Check Redis
echo -n "Redis: "
if redis-cli -h localhost ping > /dev/null 2>&1; then
    echo "✅ Running (localhost:6379)"
else
    echo "❌ Not responding"
fi

# Check PostgreSQL
echo -n "PostgreSQL: "
if pg_isready -h localhost -U simdive > /dev/null 2>&1; then
    echo "✅ Running (localhost:5432)"
else
    echo "❌ Not responding"
fi

# Check ML Services
echo -n "ML Services: "
if curl -s http://localhost:5000/health > /dev/null; then
    echo "✅ Running (http://localhost:5000)"
else
    echo "❌ Not responding"
fi

# Check Laravel
echo -n "Laravel Backend: "
if curl -s http://localhost:8000/health > /dev/null; then
    echo "✅ Running (http://localhost:8000)"
else
    echo "❌ Not responding"
fi

# Check React Frontend
echo -n "React Frontend: "
if curl -s http://localhost:3001 > /dev/null; then
    echo "✅ Running (http://localhost:3001)"
else
    echo "❌ Not responding"
fi

echo ""
echo "=========================================="
echo "  Services Ready!"
echo "=========================================="
echo ""
echo "Access your application:"
echo "  Frontend:     http://localhost:3001"
echo "  Backend:      http://localhost:8000"
echo "  ML Services:  http://localhost:5000"
echo "  Piston API:   http://localhost:2000"
echo "  Redis:        localhost:6379"
echo "  PostgreSQL:   localhost:5432"
echo ""
echo "To view logs:"
echo "  docker-compose -f docker-compose-piston.yml logs -f"
echo ""
echo "To stop containers:"
echo "  docker-compose -f docker-compose-piston.yml down"
echo ""
