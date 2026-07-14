import React, { useState } from 'react';
import { View, Text, StyleSheet, TouchableOpacity } from 'react-native';
import { timeAgo } from '../utils/timeAgo';
import { createInteraction } from '../services/api';

const PostCard = ({ post }) => {
  const [reacted, setReacted] = useState(post.has_reacted);
  const [reactionCount, setReactionCount] = useState(post.reaction_count || 0);

  const handleReaction = async () => {
    if (!reacted) {
      setReacted(true);
      setReactionCount(prev => prev + 1);
      await createInteraction(post.id, 'reaction');
    }
  };

  const getInitials = (name) => {
    return name ? name.substring(0, 2).toUpperCase() : 'U';
  };

  return (
    <View style={styles.card}>
      <View style={styles.header}>
        <View style={styles.avatarContainer}>
          <Text style={styles.avatarText}>{getInitials(post.user?.name)}</Text>
        </View>
        <View style={styles.headerText}>
          <Text style={styles.username}>{post.user?.name || 'Unknown User'}</Text>
          <Text style={styles.time}>{timeAgo(post.created_at)}</Text>
        </View>
      </View>
      
      <Text style={styles.content} numberOfLines={4}>
        {post.content}
      </Text>
      
      <View style={styles.footer}>
        <TouchableOpacity 
          style={styles.reactionButton} 
          onPress={handleReaction}
          activeOpacity={0.7}
        >
          <Text style={[styles.heartIcon, reacted && styles.heartActive]}>
            {reacted ? '❤️' : '🤍'}
          </Text>
          <Text style={[styles.reactionCount, reacted && styles.reactionCountActive]}>
            {reactionCount}
          </Text>
        </TouchableOpacity>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  card: {
    backgroundColor: '#1A1A2E',
    borderRadius: 16,
    padding: 16,
    marginHorizontal: 16,
    marginBottom: 16,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    elevation: 5,
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: 12,
  },
  avatarContainer: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#6C63FF',
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 12,
  },
  avatarText: {
    color: '#FFF',
    fontSize: 16,
    fontWeight: 'bold',
  },
  headerText: {
    flex: 1,
  },
  username: {
    color: '#FFFFFF',
    fontSize: 16,
    fontWeight: '600',
  },
  time: {
    color: '#8B8B9E',
    fontSize: 12,
    marginTop: 2,
  },
  content: {
    color: '#E0E0E0',
    fontSize: 15,
    lineHeight: 22,
    marginBottom: 16,
  },
  footer: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  reactionButton: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(255, 107, 107, 0.1)',
    paddingVertical: 6,
    paddingHorizontal: 12,
    borderRadius: 20,
  },
  heartIcon: {
    fontSize: 16,
    marginRight: 6,
  },
  heartActive: {
    transform: [{ scale: 1.1 }],
  },
  reactionCount: {
    color: '#8B8B9E',
    fontSize: 14,
    fontWeight: '500',
  },
  reactionCountActive: {
    color: '#FF6B6B',
  }
});

export default PostCard;
